<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Thanks, I've got your message</title>
</head>
<body>
    <p>Hi {{ $contactMessage->name }},</p>

    <p>Thanks for getting in touch. Your message, "{{ $contactMessage->subject }}", has arrived safely and I'll reply {{ $replyTime }}.</p>

    @if ($isWorkRequest)
        <p>As this is about work, my reply will include a few questions about scope and timing, and we can arrange a short call if that's easier. There's nothing you need to do until then.</p>
    @endif

    @if ($canReply)
        <p>If you think of anything to add, just reply to this email.</p>
    @endif

    <p>Anders<br>{{ config('app.name') }}</p>

    <p style="color: #666; font-size: 12px;">You're receiving this because this address was used on the contact form at {{ config('app.url') }}. If that wasn't you, you can ignore this email.</p>
</body>
</html>
