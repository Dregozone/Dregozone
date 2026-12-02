<?php

namespace App\Livewire\Admin;

use App\Support\NowContent;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Now page')]
class NowPageEditor extends Component
{
    /** @var array<string, list<array<string, string>>> */
    public array $sections = [];

    public function mount(): void
    {
        $this->sections = NowContent::sections();
    }

    public function addItem(string $section): void
    {
        if (! isset(NowContent::SECTIONS[$section])) {
            return;
        }

        $this->sections[$section][] = NowContent::blankItem($section);
    }

    public function removeItem(string $section, int $index): void
    {
        if (! isset($this->sections[$section][$index])) {
            return;
        }

        unset($this->sections[$section][$index]);
        $this->sections[$section] = array_values($this->sections[$section]);
    }

    public function moveUp(string $section, int $index): void
    {
        $this->swap($section, $index, $index - 1);
    }

    public function moveDown(string $section, int $index): void
    {
        $this->swap($section, $index, $index + 1);
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->validate($this->rules(), [], $this->attributeNames());

        NowContent::save($this->sections);

        $this->sections = NowContent::sections();

        session()->flash('message', 'The now page has been updated.');
    }

    /** @return array<string, list<string>> */
    protected function rules(): array
    {
        $rules = ['sections' => ['array']];

        foreach (NowContent::SECTIONS as $key => $definition) {
            $rules["sections.{$key}"] = ['array'];

            foreach (array_keys($definition['fields']) as $field) {
                $rules["sections.{$key}.*.{$field}"] = ['required', 'string', 'max:1000'];
            }
        }

        return $rules;
    }

    /** @return array<string, string> */
    protected function attributeNames(): array
    {
        $names = [];

        foreach (NowContent::SECTIONS as $key => $definition) {
            foreach ($definition['fields'] as $field => $label) {
                $names["sections.{$key}.*.{$field}"] = strtolower(strtok($label, ' (') ?: $field);
            }
        }

        return $names;
    }

    private function swap(string $section, int $from, int $to): void
    {
        if (! isset($this->sections[$section][$from], $this->sections[$section][$to])) {
            return;
        }

        [$this->sections[$section][$from], $this->sections[$section][$to]] = [$this->sections[$section][$to], $this->sections[$section][$from]];
    }

    public function render(): View
    {
        return view('livewire.admin.now-page-editor', [
            'definitions' => NowContent::SECTIONS,
            'lastUpdatedAt' => NowContent::lastUpdatedAt(),
        ]);
    }
}
