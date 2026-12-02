@extends('layouts.cebu-app')

@section('content')
    <div class="top">
        <h2>Email logs</h2>
        <p>Recent almost-your-turn email attempts.</p>
    </div>

    @if (session('status'))
        <div class="stat notice">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="stat error" role="alert">
            @foreach ($errors->all() as $message)
                <div>{{ $message }}</div>
            @endforeach
        </div>
    @endif

    <section class="stat">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Email</th>
                        <th>Queue number</th>
                        <th>Service</th>
                        <th>Status</th>
                        <th>Time</th>
                        <th>Error</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($emailLogs as $emailLog)
                        <tr>
                            <td>{{ $emailLog->patient->name }}</td>
                            <td>{{ $emailLog->email ?: '—' }}</td>
                            <td>{{ $emailLog->queueEntry->ticket_code }}</td>
                            <td>{{ $emailLog->queueEntry->service->name }}</td>
                            <td>{{ ucfirst($emailLog->status) }}</td>
                            <td>{{ ($emailLog->sent_at ?? $emailLog->updated_at)->format('M j, Y g:i A') }}</td>
                            <td>{{ $emailLog->error ?: '—' }}</td>
                            <td>
                                @if (in_array($emailLog->status, [\App\Models\EmailLog::STATUS_FAILED, \App\Models\EmailLog::STATUS_SKIPPED], true)
                                    && $emailLog->patient->email)
                                    <form method="POST" action="{{ route('email-logs.resend', $emailLog) }}">
                                        @csrf
                                        <button type="submit">Resend</button>
                                    </form>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8">No email attempts yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $emailLogs->links() }}
    </section>
@endsection
