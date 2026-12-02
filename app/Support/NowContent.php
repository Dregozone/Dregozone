<?php

namespace App\Support;

use App\Models\NowItem;
use App\Models\NowPage;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * The editable sections of /now: their names, the fields each item has, and reading and saving them.
 */
class NowContent
{
    /**
     * Section key (the variable the /now view uses) => label and item fields (field => label).
     *
     * `multiline` fields are edited in a textarea.
     *
     * @var array<string, array{label: string, fields: array<string, string>, multiline?: list<string>}>
     */
    public const SECTIONS = [
        'aiHighlights' => [
            'label' => 'AI-powered development',
            'fields' => ['title' => 'Title', 'description' => 'Description'],
            'multiline' => ['description'],
        ],
        'lifeOsStats' => [
            'label' => 'Life OS stats',
            'fields' => ['value' => 'Value', 'label' => 'Label'],
        ],
        'lifeOsImages' => [
            'label' => 'Life OS images',
            'fields' => ['file' => 'File in public/images/now', 'caption' => 'Caption'],
        ],
        'strengths' => [
            'label' => 'Professional strengths',
            'fields' => ['title' => 'Title', 'description' => 'Description'],
            'multiline' => ['description'],
        ],
        'courseEntries' => [
            'label' => 'Courses',
            'fields' => ['course' => 'Course', 'provider' => 'Provider', 'status' => 'Status (e.g. "70% complete")', 'notes' => 'Notes'],
            'multiline' => ['notes'],
        ],
        'readingList' => [
            'label' => 'Reading',
            'fields' => ['title' => 'Title', 'author' => 'Author', 'reason' => 'Why'],
        ],
        'sideProjects' => [
            'label' => 'Side projects',
            'fields' => ['title' => 'Title', 'description' => 'Description'],
        ],
        'goals' => [
            'label' => 'Goals',
            'fields' => ['label' => 'Label (e.g. a date)', 'title' => 'Title', 'description' => 'Description'],
            'multiline' => ['description'],
        ],
    ];

    /**
     * Every section's items, in order, with only the section's fields.
     *
     * @return array<string, list<array<string, string>>>
     */
    public static function sections(): array
    {
        $items = NowItem::query()->orderBy('position')->orderBy('id')->get()->groupBy('section');

        $sections = [];

        foreach (self::SECTIONS as $key => $definition) {
            $sections[$key] = ($items[$key] ?? collect())
                ->map(fn (NowItem $item) => self::onlyFields($key, $item->data ?? []))
                ->values()
                ->all();
        }

        return $sections;
    }

    public static function lastUpdatedAt(): ?CarbonInterface
    {
        return NowPage::query()->first()?->last_updated_at;
    }

    /**
     * Replace every section's items with these, in this order, and mark the page as updated.
     *
     * @param  array<string, list<array<string, mixed>>>  $sections
     */
    public static function save(array $sections): void
    {
        DB::transaction(function () use ($sections): void {
            NowItem::query()->delete();

            foreach (self::SECTIONS as $key => $definition) {
                foreach (array_values($sections[$key] ?? []) as $position => $item) {
                    NowItem::create([
                        'section' => $key,
                        'position' => $position,
                        'data' => self::onlyFields($key, $item),
                    ]);
                }
            }

            NowPage::current()->update(['last_updated_at' => now()]);
        });
    }

    /**
     * An empty item for a section.
     *
     * @return array<string, string>
     */
    public static function blankItem(string $section): array
    {
        return array_fill_keys(array_keys(self::SECTIONS[$section]['fields']), '');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private static function onlyFields(string $section, array $data): array
    {
        $item = [];

        foreach (array_keys(self::SECTIONS[$section]['fields']) as $field) {
            $item[$field] = trim((string) ($data[$field] ?? ''));
        }

        return $item;
    }
}
