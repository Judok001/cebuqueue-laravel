<?php

namespace App\Jobs;

use App\Services\AlmostUpEmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecalculateAlmostUpEmails implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $serviceId,
        public string $queueDate,
        public ?int $emailLogId = null,
    ) {}

    public function handle(AlmostUpEmailService $almostUpEmailService): void
    {
        if ($this->emailLogId !== null) {
            $almostUpEmailService->resend($this->emailLogId);

            return;
        }

        $almostUpEmailService->recalculate($this->serviceId, $this->queueDate);
    }
}
