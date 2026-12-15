<?php

namespace App\Livewire\Admin;

use App\Models\Series;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class SeriesForm extends Component
{
    public Series $series;

    public string $title = '';

    public string $slug = '';

    public string $description = '';

    public bool $isEditing = false;

    public function mount(?int $seriesId = null): void
    {
        if ($seriesId) {
            $this->series = Series::findOrFail($seriesId);
            $this->isEditing = true;
            $this->title = $this->series->title;
            $this->slug = $this->series->slug;
            $this->description = (string) $this->series->description;
        } else {
            $this->series = new Series;
        }
    }

    /** Suggest a slug from the title until one has been typed. */
    public function updatedTitle(): void
    {
        if (! $this->isEditing && blank($this->slug)) {
            $this->slug = Str::slug($this->title);
        }
    }

    public function save(): void
    {
        $this->slug = Str::slug($this->slug ?: $this->title);

        $this->validate([
            'title' => 'required|min:3|max:255',
            'slug' => ['required', 'max:255', Rule::unique('series', 'slug')->ignore($this->series->id)],
            'description' => 'nullable|max:1000',
        ]);

        $this->series->fill([
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description ?: null,
        ])->save();

        session()->flash('message', $this->isEditing ? 'Series updated.' : 'Series created.');

        $this->redirect(route('admin.series.index'), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.admin.series-form', [
            'posts' => $this->series->exists ? $this->series->posts()->get(['id', 'title', 'status', 'published_at', 'series_order']) : collect(),
        ])->title($this->isEditing ? 'Edit Series' : 'New Series');
    }
}
