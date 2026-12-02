<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['queue_entry_id', 'patient_id', 'email', 'type', 'status', 'error', 'sent_at'])]
class EmailLog extends Model
{
    public const TYPE_ALMOST_UP = 'almost_up';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function queueEntry(): BelongsTo
    {
        return $this->belongsTo(QueueTicket::class, 'queue_entry_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
