<?php

namespace Tests\Feature;

use App\Mail\AlmostUpNotificationMail;
use App\Models\EmailLog;
use App\Models\Patient;
use App\Models\QueueTicket;
use App\Models\Service;
use App\Models\User;
use App\Services\AlmostUpEmailService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Mail;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class AlmostUpEmailTest extends TestCase
{
    use DatabaseMigrations;

    public function test_waiting_patients_at_or_below_the_threshold_are_emailed_after_calling_the_first_patient(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF]);
        $service = Service::factory()->create();
        $tickets = [];

        foreach (range(1, 6) as $number) {
            $patient = Patient::factory()->create([
                'email' => 'patient'.$number.'@example.test',
            ]);
            $tickets[] = QueueTicket::factory()->for($patient)->for($service)->create([
                'sequence' => $number,
                'ticket_code' => sprintf('GEN-261202-%04d', $number),
                'created_at' => now()->addSeconds($number),
            ]);
        }

        Mail::fake();

        $this->actingAs($staff)
            ->post(route('queue.call-next', $service))
            ->assertRedirect();

        Mail::assertSent(AlmostUpNotificationMail::class, 4);
        Mail::assertSent(AlmostUpNotificationMail::class, function (AlmostUpNotificationMail $mail) use ($tickets): bool {
            return $mail->queueEntry->is($tickets[4]);
        });
        Mail::assertNotSent(AlmostUpNotificationMail::class, function (AlmostUpNotificationMail $mail) use ($tickets): bool {
            return $mail->queueEntry->is($tickets[5]);
        });
        $this->assertDatabaseHas('email_logs', [
            'queue_entry_id' => $tickets[4]->id,
            'email' => 'patient5@example.test',
            'status' => EmailLog::STATUS_SENT,
        ]);
        $this->assertDatabaseMissing('email_logs', ['queue_entry_id' => $tickets[5]->id]);
    }

    public function test_a_queue_entry_is_not_emailed_twice(): void
    {
        $service = Service::factory()->create();
        $patient = Patient::factory()->create(['email' => 'patient@example.test']);
        $ticket = QueueTicket::factory()->for($patient)->for($service)->create();
        Mail::fake();

        $almostUpEmailService = resolve(AlmostUpEmailService::class);
        $almostUpEmailService->recalculate($service->id, now()->toDateString());
        $almostUpEmailService->recalculate($service->id, now()->toDateString());

        Mail::assertSent(AlmostUpNotificationMail::class, 1);
        $this->assertDatabaseCount('email_logs', 1);
        $this->assertDatabaseHas('email_logs', [
            'queue_entry_id' => $ticket->id,
            'status' => EmailLog::STATUS_SENT,
        ]);
    }

    public function test_a_patient_without_an_email_is_logged_as_skipped(): void
    {
        $service = Service::factory()->create();
        $ticket = QueueTicket::factory()->for($service)->create([
            'patient_id' => Patient::factory()->create(['email' => null])->id,
        ]);
        Mail::fake();

        resolve(AlmostUpEmailService::class)->recalculate($service->id, now()->toDateString());

        Mail::assertNotSent(AlmostUpNotificationMail::class);
        $this->assertDatabaseHas('email_logs', [
            'queue_entry_id' => $ticket->id,
            'email' => null,
            'status' => EmailLog::STATUS_SKIPPED,
        ]);
    }

    public function test_a_mail_exception_is_logged_as_failed(): void
    {
        $service = Service::factory()->create();
        $patient = Patient::factory()->create(['email' => 'patient@example.test']);
        $ticket = QueueTicket::factory()->for($patient)->for($service)->create();
        $mailer = Mockery::mock();
        $mailer->shouldReceive('send')
            ->once()
            ->with(Mockery::type(AlmostUpNotificationMail::class))
            ->andThrow(new RuntimeException('SMTP unavailable'));
        Mail::shouldReceive('to')
            ->once()
            ->with($patient->email)
            ->andReturn($mailer);

        resolve(AlmostUpEmailService::class)->recalculate($service->id, now()->toDateString());

        $this->assertDatabaseHas('email_logs', [
            'queue_entry_id' => $ticket->id,
            'status' => EmailLog::STATUS_FAILED,
            'error' => 'SMTP unavailable',
        ]);
    }

    public function test_staff_can_view_email_logs_and_resend_a_failed_email(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF]);
        $patient = Patient::factory()->create(['email' => 'patient@example.test']);
        $ticket = QueueTicket::factory()->for($patient)->create();
        $emailLog = EmailLog::query()->create([
            'queue_entry_id' => $ticket->id,
            'patient_id' => $patient->id,
            'email' => $patient->email,
            'type' => EmailLog::TYPE_ALMOST_UP,
            'status' => EmailLog::STATUS_FAILED,
            'error' => 'SMTP unavailable',
        ]);
        Mail::fake();

        $this->actingAs($staff)
            ->get(route('email-logs.index'))
            ->assertOk()
            ->assertSeeText($patient->name)
            ->assertSeeText($ticket->ticket_code)
            ->assertSeeText('SMTP unavailable');

        $this->post(route('email-logs.resend', $emailLog))
            ->assertRedirect()
            ->assertSessionHas('status', 'Email resend queued.');

        Mail::assertSent(AlmostUpNotificationMail::class, 1);
        $this->assertDatabaseHas('email_logs', [
            'id' => $emailLog->id,
            'status' => EmailLog::STATUS_SENT,
            'error' => null,
        ]);
    }

    public function test_patient_email_must_be_a_valid_address(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF]);
        $service = Service::factory()->create();

        $this->actingAs($staff)
            ->from(route('patients'))
            ->post(route('patients.store'), [
                'name' => 'Patient with invalid email',
                'address' => 'Cebu City',
                'phone' => '09170000000',
                'email' => 'not-an-email',
                'age' => 40,
                'service_id' => $service->id,
                'priority' => QueueTicket::PRIORITY_REGULAR,
            ])
            ->assertRedirect(route('patients'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('patients', 0);
    }
}
