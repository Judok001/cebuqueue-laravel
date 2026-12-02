<?php

namespace App\Services;

use App\Jobs\RecalculateAlmostUpEmails;
use App\Mail\AlmostUpNotificationMail;
use App\Models\EmailLog;
use App\Models\QueueTicket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AlmostUpEmailService
{
    public function queueRecalculation(QueueTicket $queueEntry): void
    {
        RecalculateAlmostUpEmails::dispatch(
            $queueEntry->service_id,
            $queueEntry->queue_date->toDateString(),
        )->afterCommit();
    }

    public function queueResend(EmailLog $emailLog): void
    {
        RecalculateAlmostUpEmails::dispatch(
            $emailLog->queueEntry->service_id,
            $emailLog->queueEntry->queue_date->toDateString(),
            $emailLog->getKey(),
        )->afterCommit();
    }

    public function recalculate(int $serviceId, string $queueDate): void
    {
        $threshold = (int) config('queue.almost_up_threshold', 4);
        $waitingEntries = QueueTicket::query()
            ->where('service_id', $serviceId)
            ->whereDate('queue_date', $queueDate)
            ->where('status', QueueTicket::STATUS_WAITING)
            ->with(['patient', 'service'])
            ->inPriorityOrder()
            ->get();

        foreach ($waitingEntries as $queueEntry) {
            $position = $queueEntry->queuePosition();
            $peopleAhead = $position === null ? null : $position - 1;

            if ($peopleAhead !== null && $peopleAhead <= $threshold) {
                $this->send($queueEntry, $peopleAhead);
            }
        }
    }

    public function resend(int $emailLogId): void
    {
        $emailLog = EmailLog::query()
            ->with(['patient', 'queueEntry.patient', 'queueEntry.service'])
            ->findOrFail($emailLogId);

        if (! in_array($emailLog->status, [EmailLog::STATUS_FAILED, EmailLog::STATUS_SKIPPED], true)
            || blank($emailLog->patient->email)) {
            return;
        }

        $position = $emailLog->queueEntry->queuePosition();
        $this->send($emailLog->queueEntry, max(0, ($position ?? 1) - 1));
    }

    private function send(QueueTicket $queueEntry, int $peopleAhead): void
    {
        DB::transaction(function () use ($queueEntry, $peopleAhead): void {
            $lockedEntry = QueueTicket::query()
                ->with(['patient', 'service'])
                ->whereKey($queueEntry->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $emailLog = EmailLog::query()
                ->where('queue_entry_id', $lockedEntry->getKey())
                ->where('type', EmailLog::TYPE_ALMOST_UP)
                ->lockForUpdate()
                ->first();

            if ($emailLog?->status === EmailLog::STATUS_SENT) {
                return;
            }

            if (blank($lockedEntry->patient->email)) {
                EmailLog::updateOrCreate(
                    [
                        'queue_entry_id' => $lockedEntry->getKey(),
                        'type' => EmailLog::TYPE_ALMOST_UP,
                    ],
                    [
                        'patient_id' => $lockedEntry->patient_id,
                        'email' => null,
                        'status' => EmailLog::STATUS_SKIPPED,
                        'error' => null,
                        'sent_at' => null,
                    ],
                );

                return;
            }

            $emailLog = EmailLog::updateOrCreate(
                [
                    'queue_entry_id' => $lockedEntry->getKey(),
                    'type' => EmailLog::TYPE_ALMOST_UP,
                ],
                [
                    'patient_id' => $lockedEntry->patient_id,
                    'email' => $lockedEntry->patient->email,
                    'status' => EmailLog::STATUS_FAILED,
                    'error' => null,
                    'sent_at' => null,
                ],
            );

            try {
                Mail::to($lockedEntry->patient->email)
                    ->send(new AlmostUpNotificationMail($lockedEntry, $peopleAhead));

                $emailLog->update([
                    'status' => EmailLog::STATUS_SENT,
                    'error' => null,
                    'sent_at' => now(),
                ]);
            } catch (Throwable $exception) {
                $emailLog->update([
                    'status' => EmailLog::STATUS_FAILED,
                    'error' => $exception->getMessage(),
                    'sent_at' => null,
                ]);
            }
        });
    }
}
