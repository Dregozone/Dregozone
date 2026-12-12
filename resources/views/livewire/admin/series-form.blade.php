<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                {{ $isEditing ? 'Edit Series' : 'New Series' }}
            </h1>
            <p class="text-gray-600 dark:text-gray-300 mt-2">
                Posts join a series, and get their part number, in the post form.
            </p>
        </div>
        <a href="{{ route('admin.series.index') }}"
            class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 font-medium">
            ← Back to Series
        </a>
    </div>

    <form wire:submit="save" class="space-y-8">
        <div>
            <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Title *</label>
            <input type="text" wire:model.blur="title" id="title"
                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                placeholder="Running a local AI pipeline" required>
            @error('title')
                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="slug" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Slug *</label>
            <input type="text" wire:model="slug" id="slug"
                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                placeholder="local-ai-pipeline">
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">The page is /blog/series/<em>slug</em>.</p>
            @error('slug')
                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
            <textarea wire:model="description" id="description" rows="3"
                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                placeholder="What the series covers, shown on its page."></textarea>
            @error('description')
                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        @if ($posts->isNotEmpty())
            <div>
                <h2 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Parts, in reading order</h2>
                <ol class="divide-y divide-gray-200 dark:divide-gray-700 rounded-md border border-gray-200 dark:border-gray-700">
                    @foreach ($posts as $part)
                        <li class="flex items-center justify-between px-4 py-2 text-sm">
                            <span class="text-gray-900 dark:text-white">
                                <span class="text-gray-500 dark:text-gray-400">{{ $part->series_order ?? '–' }}.</span>
                                <a href="{{ route('admin.blog.edit', $part->id) }}" class="hover:underline">{{ $part->title }}</a>
                            </span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $part->status === 'published' && $part->published_at?->isPast() ? 'Live' : ($part->status === 'published' ? 'Scheduled' : 'Draft') }}
                            </span>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif

        <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200 dark:border-gray-700">
            <a href="{{ route('admin.series.index') }}"
                class="px-6 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200">
                Cancel
            </a>
            <button type="submit"
                class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md font-medium transition-colors duration-200">
                {{ $isEditing ? 'Update Series' : 'Create Series' }}
            </button>
        </div>
    </form>
</div>
