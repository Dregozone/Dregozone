<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Please confirm your subscription</title>
</head>
<body>
    <p>Hi{{ $subscriber->name ? ' '.$subscriber->name : '' }},</p>

    <p>Someone (hopefully you) asked to get new posts from {{ config('app.name') }} by email. Please confirm it's you:</p>

    <p><a href="{{ $confirmUrl }}">Confirm my subscription</a></p>

    <p>{{ $frequency }}</p>

    <p style="color: #666; font-size: 12px;">The link works for {{ $days }} days. If you didn't sign up, ignore this email: you won't be added and won't hear from me again.</p>
</body>
</html>
