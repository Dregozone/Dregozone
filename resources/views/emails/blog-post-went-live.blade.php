<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Blog post published</title>
</head>
<body>
    <p><strong>{{ $post->title }}</strong> is now live on {{ config('app.name') }}. It went live at {{ $wentLiveAt }}.</p>

    @if ($series)
        <p>It's part {{ $post->series_order }} of the series "{{ $series->title }}".</p>
    @endif

    <ul>
        <li><a href="{{ $postUrl }}">View the post</a></li>
        <li><a href="{{ $editUrl }}">Edit it in the admin</a></li>
        <li><a href="{{ $previewUrl }}">Open the admin preview</a>, where you can send it to the newsletter</li>
    </ul>
</body>
</html>
