<?php

namespace App\Support\DraftAssistant;

use App\Models\Tag;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Asks an OpenAI-compatible chat completions endpoint (services.ai_assist) to suggest an excerpt,
 * tags and a social description for a post. Disabled unless a URL and a model are configured.
 */
class DraftAssistant
{
    public const EXCERPT_MAX = 180;

    public const SOCIAL_MAX = 280;

    public const CONTENT_MAX = 6000;

    public const MIN_TAGS = 3;

    public const MAX_TAGS = 5;

    public static function isConfigured(): bool
    {
        return filled(config('services.ai_assist.url')) && filled(config('services.ai_assist.model'));
    }

    /**
     * @throws DraftAssistantException
     */
    public function suggest(string $title, string $content): DraftSuggestions
    {
        if (! self::isConfigured()) {
            throw DraftAssistantException::unreachable();
        }

        $existingTags = Tag::allNames()->all();

        try {
            $response = Http::acceptJson()
                ->timeout((int) config('services.ai_assist.timeout', 20))
                ->connectTimeout(5)
                ->when(filled(config('services.ai_assist.key')), fn ($request) => $request->withToken(config('services.ai_assist.key')))
                ->post($this->endpoint(), $this->payload($title, $content, $existingTags))
                ->throw();
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            throw DraftAssistantException::unreachable();
        }

        $message = $response->json('choices.0.message.content');

        if (! is_string($message)) {
            throw DraftAssistantException::unusableReply();
        }

        return $this->parse($message, $existingTags);
    }

    /**
     * Turn the model's reply into validated suggestions, preferring existing tags.
     *
     * @param  list<string>  $existingTags
     *
     * @throws DraftAssistantException
     */
    public function parse(string $reply, array $existingTags): DraftSuggestions
    {
        $data = $this->decodeJson($reply);

        $excerpt = $this->cleanText($data['excerpt'] ?? null);
        $social = $this->cleanText($data['social_description'] ?? null);
        $tags = $data['tags'] ?? null;

        if ($excerpt === '' || $social === '' || ! is_array($tags)) {
            throw DraftAssistantException::unusableReply();
        }

        $tags = $this->chooseTags($tags, $existingTags);

        if ($tags === []) {
            throw DraftAssistantException::unusableReply();
        }

        return new DraftSuggestions(
            excerpt: $this->limit($excerpt, self::EXCERPT_MAX),
            tags: $tags,
            socialDescription: $this->limit($social, self::SOCIAL_MAX),
        );
    }

    private function endpoint(): string
    {
        $url = rtrim((string) config('services.ai_assist.url'), '/');

        return str_ends_with($url, '/chat/completions') ? $url : $url.'/chat/completions';
    }

    /**
     * @param  list<string>  $existingTags
     * @return array<string, mixed>
     */
    private function payload(string $title, string $content, array $existingTags): array
    {
        $plain = Str::limit(trim((string) preg_replace('/\s+/u', ' ', strip_tags($content))), self::CONTENT_MAX, '');

        $instructions = implode("\n", [
            'You help a developer publish posts on his personal blog. Reply with JSON only, no other text.',
            'Return an object with exactly these keys:',
            '- "excerpt": one or two plain sentences summarising the post, at most '.self::EXCERPT_MAX.' characters.',
            '- "tags": '.self::MIN_TAGS.' to '.self::MAX_TAGS.' short tags. Choose from the existing tags first; only invent a tag when none fits.',
            '- "social_description": one engaging sentence for sharing the post on LinkedIn or Mastodon, at most '.self::SOCIAL_MAX.' characters, no hashtags.',
            'Write in British English. Do not invent facts that are not in the post.',
            'Existing tags: '.($existingTags === [] ? '(none)' : implode(', ', $existingTags)),
        ]);

        return [
            'model' => config('services.ai_assist.model'),
            'temperature' => 0.3,
            'stream' => false,
            'messages' => [
                ['role' => 'system', 'content' => $instructions],
                ['role' => 'user', 'content' => "Title: {$title}\n\nPost:\n{$plain}"],
            ],
            'response_format' => [
                'type' => 'json_schema',
                'json_schema' => [
                    'name' => 'post_suggestions',
                    'strict' => true,
                    'schema' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['excerpt', 'tags', 'social_description'],
                        'properties' => [
                            'excerpt' => ['type' => 'string'],
                            'tags' => ['type' => 'array', 'items' => ['type' => 'string']],
                            'social_description' => ['type' => 'string'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @throws DraftAssistantException
     */
    private function decodeJson(string $reply): array
    {
        $reply = trim($reply);

        // Some local models wrap JSON in a code fence or add a sentence around it.
        if (! str_starts_with($reply, '{') && preg_match('/\{.*\}/s', $reply, $match)) {
            $reply = $match[0];
        }

        $data = json_decode($reply, true);

        if (! is_array($data) || array_is_list($data)) {
            throw DraftAssistantException::unusableReply();
        }

        return $data;
    }

    private function cleanText(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        return trim((string) preg_replace('/\s+/u', ' ', strip_tags($value)));
    }

    /**
     * Existing tags (matched case-insensitively, in their stored spelling) first, then new ones.
     *
     * @param  array<mixed>  $suggested
     * @param  list<string>  $existingTags
     * @return list<string>
     */
    private function chooseTags(array $suggested, array $existingTags): array
    {
        $existingBySlug = collect($existingTags)->keyBy(fn (string $tag) => Str::slug($tag));

        $existing = [];
        $new = [];

        foreach ($suggested as $tag) {
            $tag = Str::limit($this->cleanText($tag), 40, '');
            $slug = Str::slug($tag);

            if ($slug === '' || isset($existing[$slug]) || isset($new[$slug])) {
                continue;
            }

            if ($existingBySlug->has($slug)) {
                $existing[$slug] = $existingBySlug->get($slug);
            } else {
                $new[$slug] = $tag;
            }
        }

        return array_slice(array_values([...$existing, ...$new]), 0, self::MAX_TAGS);
    }

    private function limit(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }

        $cut = mb_substr($text, 0, $max - 1);
        $lastSpace = mb_strrpos($cut, ' ');

        return rtrim($lastSpace > $max / 2 ? mb_substr($cut, 0, $lastSpace) : $cut, ' ,.;:').'…';
    }
}
