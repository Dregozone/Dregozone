<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Unanswered work requests</title>
</head>
<body>
    <p>{{ $contactMessages->count() === 1 ? 'This work request has' : 'These work requests have' }} been waiting more than {{ $hours }} hours without being replied to, actioned or ignored on {{ config('app.name') }}.</p>

    <ul>
        @foreach ($contactMessages as $contactMessage)
            <li>
                <strong>{{ $contactMessage->subject }}</strong>, from {{ $contactMessage->name }} ({{ $contactMessage->email }}),
                received {{ $contactMessage->created_at->timezone('Europe/London')->format('d M Y, H:i T') }}
                ({{ $contactMessage->created_at->diffForHumans() }}), status: {{ $contactMessage->status }}
            </li>
        @endforeach
    </ul>

    <p><a href="{{ $adminUrl }}">Answer them in the admin area</a></p>
</body>
</html>
