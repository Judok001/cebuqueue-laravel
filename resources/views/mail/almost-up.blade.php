<div style="font-family: Arial, sans-serif; color: #1f2937;">
    <h1 style="color: #0f5c4d;">{{ config('app.name', 'CebuQueue') }}</h1>
    <p>Hello!</p>
    <p>Your turn is getting close for <strong>{{ $queueEntry->service->name }}</strong>.</p>
    <p>Your queue number is <strong>{{ $queueEntry->ticket_code }}</strong>, with
        {{ $peopleAhead }} {{ \Illuminate\Support\Str::plural('person', $peopleAhead) }} ahead of you.</p>
    <p>Please stay nearby and be ready to proceed when your number is called.</p>
    <p>Thank you for using {{ config('app.name', 'CebuQueue') }}.</p>
</div>
