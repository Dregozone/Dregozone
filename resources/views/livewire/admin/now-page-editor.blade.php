<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex flex-wrap justify-between items-start gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Now page</h1>
            <p class="text-gray-600 dark:text-gray-300 mt-2">
                Edit, reorder and remove the items on <a href="{{ route('now') }}" target="_blank" class="underline">/now</a>. Saving updates its "Last updated" date.
            </p>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1" data-last-updated>
                Last updated: {{ $lastUpdatedAt ? $lastUpdatedAt->timezone('Europe/London')->format('j F Y, H:i') : 'never' }}
            </p>
        </div>
        <a href="{{ route('now') }}" target="_blank"
            class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 font-medium">
            View /now ↗
        </a>
    </div>

    @if (session()->has('message'))
        <div class="mb-6 rounded-md bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-4 text-sm text-green-800 dark:text-green-300" role="status">
            {{ session('message') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-md bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-4 text-sm text-red-700 dark:text-red-300" role="alert">
            Some items are missing details. Nothing was saved; check the fields marked below.
        </div>
    @endif

    <form wire:submit="save" class="space-y-10">
        @foreach ($definitions as $key => $definition)
            <section class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5" wire:key="section-{{ $key }}" data-section="{{ $key }}">
                <div class="flex items-center justify-between gap-4 mb-4">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ $definition['label'] }}
                        <span class="ml-1 text-sm font-normal text-gray-500 dark:text-gray-400">({{ count($sections[$key] ?? []) }})</span>
                    </h2>
                    <button type="button" wire:click="addItem('{{ $key }}')"
                        class="text-sm font-medium text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300">
                        + Add item
                    </button>
                </div>

                <ol class="space-y-4">
                    @forelse ($sections[$key] ?? [] as $index => $item)
                        <li class="rounded-md border border-gray-200 dark:border-gray-700 p-4" wire:key="item-{{ $key }}-{{ $index }}">
                            <div class="flex items-center justify-between mb-3">
                                <span class="font-mono text-xs text-gray-500 dark:text-gray-400">#{{ $index + 1 }}</span>
                                <div class="flex items-center gap-1">
                                    <button type="button" wire:click="moveUp('{{ $key }}', {{ $index }})" @disabled($loop->first)
                                        class="px-2 py-1 text-sm rounded text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 disabled:opacity-30" aria-label="Move up">↑</button>
                                    <button type="button" wire:click="moveDown('{{ $key }}', {{ $index }})" @disabled($loop->last)
                                        class="px-2 py-1 text-sm rounded text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 disabled:opacity-30" aria-label="Move down">↓</button>
                                    <button type="button" wire:click="removeItem('{{ $key }}', {{ $index }})" wire:confirm="Remove this item?"
                                        class="ml-2 px-2 py-1 text-sm rounded text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20">Remove</button>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach ($definition['fields'] as $field => $label)
                                    @php
                                        $multiline = in_array($field, $definition['multiline'] ?? [], true);
                                        $id = "now-{$key}-{$index}-{$field}";
                                    @endphp
                                    <div @class(['sm:col-span-2' => $multiline])>
                                        <label for="{{ $id }}" class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">{{ $label }}</label>
                                        @if ($multiline)
                                            <textarea id="{{ $id }}" rows="2" wire:model="sections.{{ $key }}.{{ $index }}.{{ $field }}"
                                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm text-sm bg-white dark:bg-gray-700 text-gray-900 dark:text-white"></textarea>
                                        @else
                                            <input id="{{ $id }}" type="text" wire:model="sections.{{ $key }}.{{ $index }}.{{ $field }}"
                                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm text-sm bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                                        @endif
                                        @error("sections.{$key}.{$index}.{$field}")
                                            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endforeach
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-gray-500 dark:text-gray-400">No items yet: this section shows nothing on /now until you add one.</li>
                    @endforelse
                </ol>
            </section>
        @endforeach

        <div class="sticky bottom-0 flex justify-end gap-4 border-t border-gray-200 dark:border-gray-700 bg-white/90 dark:bg-gray-900/90 py-4 backdrop-blur">
            <button type="submit"
                class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md font-medium transition-colors duration-200">
                Save now page
            </button>
        </div>
    </form>
</div>
