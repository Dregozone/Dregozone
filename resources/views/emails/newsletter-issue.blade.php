<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $post->title }}</title>
</head>
<body style="margin: 0; padding: 24px; background: #f5f5f4; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #1c1917;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden;">
        @if ($isTest)
            <p style="margin: 0; padding: 8px 24px; background: #fef3c7; color: #92400e; font-size: 13px;">Test send: only you received this.@unless ($isLive) This post isn't published yet, so its link opens the admin preview (sign in first).@endunless</p>
        @endif

        @if ($imageUrl)
            <a href="{{ $postUrl }}"><img src="{{ $imageUrl }}" alt="" width="600" style="display: block; width: 100%; height: auto; border: 0;"></a>
        @endif

        <div style="padding: 24px;">
            <p style="margin: 0 0 8px; font-size: 12px; letter-spacing: 0.08em; text-transform: uppercase; color: #78716c;">New on {{ config('app.name') }}</p>
            <h1 style="margin: 0 0 16px; font-size: 24px; line-height: 1.25;"><a href="{{ $postUrl }}" style="color: #1c1917; text-decoration: none;">{{ $post->title }}</a></h1>
            <p style="margin: 0 0 24px; font-size: 16px; line-height: 1.6; color: #44403c;">{{ $summary }}</p>
            <p style="margin: 0 0 8px;">
                <a href="{{ $postUrl }}" style="display: inline-block; padding: 12px 20px; background: #0f766e; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 600;">Read the full post</a>
            </p>
        </div>
    </div>

    <p style="max-width: 600px; margin: 16px auto 0; font-size: 12px; line-height: 1.5; color: #78716c; text-align: center;">
        You're getting this because you subscribed to new posts from {{ config('app.name') }}. {{ config('newsletter.frequency') }}<br>
        <a href="{{ $unsubscribeUrl }}" style="color: #78716c;">Unsubscribe</a>
    </p>
</body>
</html>
