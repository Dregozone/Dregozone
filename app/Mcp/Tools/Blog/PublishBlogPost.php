<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Throwable;

#[Description('Publish a post now, or schedule it with publish_at so it goes live by itself at that time (UK time unless the time gives its own offset). Until then it stays hidden and can still be edited, rescheduled with this tool, or taken back to a draft with unschedule-blog-post. Only call this when the person has explicitly asked to publish or schedule this post, and pass confirm: true. It changes nothing but when the post goes live, and can\'t unpublish a live post.')]
class PublishBlogPost extends AdminTool
{
    /** Times without an offset are the site owner's, in the UK. */
    public const TIMEZONE = BlogPost::TIMEZONE;

    public const MAX_DAYS_AHEAD = 366;

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
            'publish_at' => ['nullable', 'string', 'max:64'],
            'confirm' => ['required', 'accepted'],
        ], [
            'confirm.required' => 'Publishing needs confirm: true, given only when the person has asked to publish this post.',
            'confirm.accepted' => 'Publishing needs confirm: true, given only when the person has asked to publish this post.',
        ]);

        $post = BlogPost::find($validated['id']);

        if (! $post) {
            return Response::error('No blog post found with that id.');
        }

        if ($post->isLive()) {
            return Response::error('This post is already published and live.');
        }

        $publishAt = null;

        if (filled($validated['publish_at'] ?? null)) {
            try {
                $publishAt = CarbonImmutable::parse($validated['publish_at'], self::TIMEZONE)->utc();
            } catch (Throwable) {
                return Response::error('publish_at isn\'t a date and time I can read. Use a form like 2026-12-16 15:00 (UK time) or 2026-12-16T15:00:00Z.');
            }

            if ($publishAt->lte(now()->addMinute())) {
                return Response::error('publish_at is in the past (or under a minute away). Leave it out to publish now.');
            }

            if ($publishAt->gt(now()->addDays(self::MAX_DAYS_AHEAD))) {
                return Response::error('publish_at is more than a year away. Check the date.');
            }
        }

        $missing = collect([
            'a title' => mb_strlen(trim((string) $post->title)) < 3,
            'an excerpt of at least 10 characters' => mb_strlen(trim((string) $post->excerpt)) < 10,
            'some content' => blank(trim(strip_tags((string) $post->content, '<img><video><iframe>'))),
        ])->filter()->keys();

        if ($missing->isNotEmpty()) {
            return Response::error('This post can\'t be published yet: it needs '.$missing->join(', ', ' and ').'.');
        }

        $post->status = 'published';
        $post->published_at = $publishAt ?? now();
        $post->save();

        return Response::json(PostPresenter::full($post->refresh()));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The post\'s id: a draft, or a scheduled post to reschedule.')->required(),
            'publish_at' => $schema->string()->description('When it goes live, such as "2026-12-16 15:00" (UK time) or an ISO 8601 time with an offset. Leave out to publish now.'),
            'confirm' => $schema->boolean()->description('Must be true: confirms the person asked to publish or schedule this post.')->required(),
        ];
    }
}
