<?php

namespace App\Support;

use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Str;

/**
 * Reading aids for a blog post's HTML: word count and reading time, heading ids with a
 * table of contents, and a safe place to split the post for an in-post call-to-action.
 *
 * The HTML is only parsed and re-serialised when something actually changes it, so a short
 * post with few headings is rendered exactly as it was written.
 */
class PostContent
{
    public const WORDS_PER_MINUTE = 230;

    /** Posts with at least this many h2/h3 headings get a table of contents. */
    public const MIN_TOC_HEADINGS = 3;

    /** Posts longer than this get a call-to-action roughly a third of the way in. */
    public const CTA_MIN_WORDS = 1200;

    /** @var list<array{id: string, text: string, level: int}> */
    private array $headings = [];

    /** @var list<string> */
    private array $parts;

    private int $wordCount;

    public function __construct(private readonly string $html)
    {
        $this->wordCount = self::countWords($html);
        $this->parts = [$html];
        $this->process();
    }

    public static function make(?string $html): self
    {
        return new self((string) $html);
    }

    public static function countWords(?string $html): int
    {
        $text = html_entity_decode(strip_tags(preg_replace('/<(br|\/p|\/li|\/h\d|\/div|\/pre|\/td|\/th)\b[^>]*>/i', ' $0', (string) $html)), ENT_QUOTES | ENT_HTML5);

        return count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY));
    }

    /** Whole minutes to read the given HTML at about 230 words a minute, never less than one. */
    public static function readingMinutes(?string $html): int
    {
        return max(1, (int) ceil(self::countWords($html) / self::WORDS_PER_MINUTE));
    }

    public function wordCount(): int
    {
        return $this->wordCount;
    }

    /** @return list<array{id: string, text: string, level: int}> */
    public function headings(): array
    {
        return $this->headings;
    }

    public function hasTableOfContents(): bool
    {
        return count($this->headings) >= self::MIN_TOC_HEADINGS;
    }

    /**
     * The post's HTML in one part, or two when a call-to-action goes between them.
     *
     * @return list<string>
     */
    public function parts(): array
    {
        return $this->parts;
    }

    public function hasCallToAction(): bool
    {
        return count($this->parts) === 2;
    }

    public function html(): string
    {
        return implode('', $this->parts);
    }

    private function process(): void
    {
        if (trim($this->html) === '') {
            return;
        }

        $wantsCta = $this->wordCount > self::CTA_MIN_WORDS;

        // Cheap pre-check: skip parsing when neither feature could apply.
        if (! $wantsCta && preg_match_all('/<h[23][\s>]/i', $this->html) < self::MIN_TOC_HEADINGS) {
            return;
        }

        $document = HTMLDocument::createFromString(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$this->html.'</body></html>',
            LIBXML_NOERROR,
        );
        $body = $document->body;
        $changed = false;

        $headingElements = $body->querySelectorAll('h2, h3');

        if ($headingElements->length >= self::MIN_TOC_HEADINGS) {
            $used = [];

            foreach ($body->querySelectorAll('[id]') as $element) {
                $used[$element->getAttribute('id')] = true;
            }

            foreach ($headingElements as $heading) {
                $text = trim(preg_replace('/\s+/u', ' ', $heading->textContent));

                if ($text === '') {
                    continue;
                }

                $id = $heading->getAttribute('id');

                if ($id === null || $id === '') {
                    $id = $this->uniqueId($text, $used);
                    $heading->setAttribute('id', $id);
                    $changed = true;
                }

                $this->headings[] = ['id' => $id, 'text' => $text, 'level' => (int) substr($heading->tagName, 1)];
            }

            if (count($this->headings) < self::MIN_TOC_HEADINGS) {
                $this->headings = [];
            }
        }

        $splitAfter = $wantsCta ? $this->ctaSplitIndex($body) : null;

        if ($splitAfter === null) {
            if ($changed) {
                $this->parts = [$body->innerHTML];
            }

            return;
        }

        $before = '';
        $after = '';
        $index = 0;

        foreach ($body->childNodes as $node) {
            $html = $document->saveHtml($node);

            if ($index <= $splitAfter) {
                $before .= $html;
            } else {
                $after .= $html;
            }

            $index++;
        }

        $this->parts = [$before, $after];
    }

    /**
     * The index of the top-level node after which the call-to-action goes: the first block
     * that ends at least a third of the way through the words, never straight after a
     * heading, and always with real content after it. Null when there is no such place.
     */
    private function ctaSplitIndex(Element $body): ?int
    {
        $target = $this->wordCount / 3;
        $nodes = iterator_to_array($body->childNodes);
        $words = 0;
        $candidate = null;

        foreach ($nodes as $index => $node) {
            $words += self::countWords($node instanceof Element ? $node->textContent : (string) $node->textContent);

            if ($words < $target || ! $node instanceof Element) {
                continue;
            }

            if (preg_match('/^h[1-6]$/i', $node->tagName)) {
                continue;
            }

            $candidate = $index;
            break;
        }

        if ($candidate === null) {
            return null;
        }

        $remaining = 0;

        foreach (array_slice($nodes, $candidate + 1) as $node) {
            $remaining += self::countWords((string) $node->textContent);
        }

        return $remaining > 0 ? $candidate : null;
    }

    /** @param array<string, true> $used */
    private function uniqueId(string $text, array &$used): string
    {
        $base = Str::slug($text) ?: 'section';
        $id = $base;
        $suffix = 2;

        while (isset($used[$id])) {
            $id = $base.'-'.$suffix++;
        }

        $used[$id] = true;

        return $id;
    }
}
