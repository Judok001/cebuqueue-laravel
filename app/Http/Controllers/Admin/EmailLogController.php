<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Services\AlmostUpEmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EmailLogController extends Controller
{
    public function index(): View
    {
        return view('admin.email-logs', [
            'emailLogs' => EmailLog::query()
                ->with(['patient', 'queueEntry.service'])
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->paginate(25),
        ]);
    }

    public function resend(EmailLog $emailLog, AlmostUpEmailService $almostUpEmailService): RedirectResponse
    {
        $emailLog->load(['patient', 'queueEntry']);

        if (! in_array($emailLog->status, [EmailLog::STATUS_FAILED, EmailLog::STATUS_SKIPPED], true)
            || blank($emailLog->patient->email)) {
            return back()->withErrors(['email' => 'This email cannot be resent until the patient has a valid email address.']);
        }

        $almostUpEmailService->queueResend($emailLog);

        return back()->with('status', 'Email resend queued.');
    }
}
