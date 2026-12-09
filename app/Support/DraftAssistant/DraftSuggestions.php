<?php

namespace App\Support\DraftAssistant;

/**
 * Validated suggestions for a post: nothing here is applied until the admin chooses to.
 */
final class DraftSuggestions
{
    /**
     * @param  list<string>  $tags
     */
    public function __construct(
        public readonly string $excerpt,
        public readonly array $tags,
        public readonly string $socialDescription,
    ) {}

    /** @return array{excerpt: string, tags: list<string>, social_description: string} */
    public function toArray(): array
    {
        return [
            'excerpt' => $this->excerpt,
            'tags' => $this->tags,
            'social_description' => $this->socialDescription,
        ];
    }
}
