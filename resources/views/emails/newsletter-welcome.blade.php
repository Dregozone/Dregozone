<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>You're subscribed</title>
</head>
<body>
    <p>Hi{{ $subscriber->name ? ' '.$subscriber->name : '' }},</p>

    <p>Thanks for confirming: you're on the list. When I publish something worth reading, it'll arrive here. {{ $frequency }}</p>

    @if ($popularPosts->isNotEmpty())
        <p>While you wait, these are the posts people read most:</p>
        <ul>
            @foreach ($popularPosts as $post)
                <li><a href="{{ route('blog.post', $post) }}">{{ $post->title }}</a></li>
            @endforeach
        </ul>
    @endif

    <p>Anders<br>{{ config('app.name') }}</p>

    <p style="color: #666; font-size: 12px;">Changed your mind? <a href="{{ $unsubscribeUrl }}">Unsubscribe</a> with one click.</p>
</body>
</html>
