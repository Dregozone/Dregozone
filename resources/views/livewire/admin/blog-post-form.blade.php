    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                    {{ $isEditing ? 'Edit Post' : 'Create New Post' }}
                </h1>
                <p class="text-gray-600 dark:text-gray-300 mt-2">
                    {{ $isEditing ? 'Update your blog post' : 'Write a new blog post' }}
                </p>
            </div>
            <a href="{{ route('admin.blog.index') }}"
                class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 font-medium">
                ← Back to Posts
            </a>
        </div>

        @if ($isEditing && $post->exists)
            @php $canonicalUrl = route('blog.post', $post); @endphp
            <div x-data="{ copied: false }" class="mb-8 rounded-md border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-4" data-canonical-url>
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Canonical URL</p>
                <div class="mt-2 flex items-center gap-2">
                    <input type="text" readonly value="{{ $canonicalUrl }}" aria-label="Canonical URL" @focus="$event.target.select()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white font-mono text-sm">
                    <button type="button" @click="navigator.clipboard.writeText(@js($canonicalUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                        class="shrink-0 px-3 py-2 rounded-md border border-gray-300 dark:border-gray-600 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                        <span x-show="!copied">Copy</span><span x-show="copied" x-cloak>Copied</span>
                    </button>
                </div>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Use this as the canonical URL when cross-posting. Changing the title changes the URL.</p>
            </div>
        @endif

        <form wire:submit="save" class="space-y-8">
            <!-- Title -->
            <div>
                <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Title *
                </label>
                <input type="text" wire:model="title" id="title"
                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                    placeholder="Enter post title..." required>
                @error('title')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            @if ($assistantEnabled)
                <!-- Draft assistant -->
                <div class="rounded-md border border-indigo-200 dark:border-indigo-800 bg-indigo-50/60 dark:bg-indigo-950/30 p-4" data-draft-assistant>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-gray-900 dark:text-white">Draft assistant</p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Suggests an excerpt, tags and a social description from the title and content. Nothing changes until you choose "Use this" and save.</p>
                        </div>
                        <button type="button" wire:click="suggest" wire:loading.attr="disabled" wire:target="suggest"
                            class="shrink-0 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-sm rounded-md font-medium transition-colors duration-200">
                            <span wire:loading.remove wire:target="suggest">Suggest</span>
                            <span wire:loading wire:target="suggest">Thinking…</span>
                        </button>
                    </div>

                    @if ($suggestionError)
                        <p class="mt-3 text-sm text-red-600 dark:text-red-400" role="alert">{{ $suggestionError }}</p>
                    @endif

                    @if ($suggestions)
                        <dl class="mt-4 space-y-4">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Excerpt</dt>
                                <dd class="mt-1 flex items-start justify-between gap-3">
                                    <p class="text-sm text-gray-800 dark:text-gray-200">{{ $suggestions['excerpt'] }}</p>
                                    <button type="button" wire:click="useSuggestedExcerpt" class="shrink-0 text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:underline">Use this</button>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Tags</dt>
                                <dd class="mt-1 flex items-start justify-between gap-3">
                                    <p class="flex flex-wrap gap-1.5">
                                        @foreach ($suggestions['tags'] as $suggestedTag)
                                            <span @class([
                                                'rounded-full px-2 py-0.5 text-xs',
                                                'bg-gray-200 text-gray-800 dark:bg-gray-700 dark:text-gray-200' => in_array($suggestedTag, $availableTags, true),
                                                'bg-amber-100 text-amber-900 dark:bg-amber-900/50 dark:text-amber-200' => ! in_array($suggestedTag, $availableTags, true),
                                            ])>{{ $suggestedTag }}@unless (in_array($suggestedTag, $availableTags, true)) (new)@endunless</span>
                                        @endforeach
                                    </p>
                                    <button type="button" wire:click="useSuggestedTags" class="shrink-0 text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:underline">Use this</button>
                                </dd>
                            </div>
                            <div x-data="{ copied: false }">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Social description</dt>
                                <dd class="mt-1 flex items-start justify-between gap-3">
                                    <p class="text-sm text-gray-800 dark:text-gray-200">{{ $suggestions['social_description'] }}</p>
                                    <button type="button" @click="navigator.clipboard.writeText(@js($suggestions['social_description'])); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="shrink-0 text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                        <span x-show="!copied">Copy</span><span x-show="copied" x-cloak>Copied</span>
                                    </button>
                                </dd>
                            </div>
                        </dl>
                    @endif
                </div>
            @endif

            <!-- Excerpt -->
            <div>
                <label for="excerpt" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Excerpt *
                </label>
                <textarea wire:model="excerpt" id="excerpt" rows="3"
                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                    placeholder="Brief description of the post..." required></textarea>
                @error('excerpt')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Content -->
            <div>
                <label for="content" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Content *
                </label>
                <textarea wire:model="content" id="content" rows="15"
                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white font-mono"
                    placeholder="Write your blog post content here. You can use HTML tags for formatting..." required></textarea>
                @error('content')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    You can use HTML tags for formatting. Common tags: &lt;h2&gt;, &lt;p&gt;, &lt;strong&gt;, &lt;em&gt;,
                    &lt;ul&gt;, &lt;li&gt;, &lt;code&gt;
                </p>
            </div>

            <!-- Featured Image -->
            <flux:field>
                <flux:label>Featured Image</flux:label>
                <livewire:admin.image-picker wire:model="pendingImageId" :key="'blog-image-'.$post->id" />
                <flux:description>
                    Select from your <a href="{{ route('admin.images.index') }}" target="_blank" class="underline">image library</a>. Upload new images there first.
                </flux:description>
            </flux:field>

            <!-- Tags -->
            <flux:field>
                <flux:label>Tags</flux:label>
                <flux:pillbox wire:model="tags" multiple searchable placeholder="Choose tags...">
                    @foreach ($availableTags as $tag)
                        <flux:pillbox.option value="{{ $tag }}">{{ $tag }}</flux:pillbox.option>
                    @endforeach
                </flux:pillbox>
                <flux:error name="tags" />
            </flux:field>

            <!-- Create New Tag -->
            <div class="rounded-md border border-dashed border-gray-300 dark:border-gray-600 p-4">
                @if ($showNewTagInput)
                    <div class="flex items-center gap-3">
                        <input type="text" wire:model="newTagName"
                            placeholder="New tag name..."
                            class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm"
                            wire:keydown.enter.prevent="createTag" />
                        <button type="button" wire:click="createTag"
                            class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm rounded-md font-medium transition-colors duration-200">
                            Add Tag
                        </button>
                        <button type="button" wire:click="$set('showNewTagInput', false)"
                            class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200">
                            Cancel
                        </button>
                    </div>
                    @error('newTagName')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                @else
                    <button type="button" wire:click="$set('showNewTagInput', true)"
                        class="flex items-center gap-2 text-sm text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 font-medium">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Create a new tag
                    </button>
                @endif
            </div>

            <!-- Status and Publish Date -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Status *
                    </label>
                    <select wire:model.live="status" id="status"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                        required>
                        <option value="draft">Draft</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="published">Published</option>
                    </select>
                    @error('status')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                @if ($status === 'draft')
                    <p class="text-sm text-gray-500 dark:text-gray-400 md:pt-9">
                        Drafts stay hidden. To publish at a set time, choose Scheduled.
                    </p>
                @else
                <div wire:key="published-at">
                    <label for="published_at" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        {{ $status === 'scheduled' ? 'Goes live at (UK time) *' : 'Publish Date (UK time)' }}
                    </label>
                    <input type="datetime-local" wire:model="published_at" id="published_at"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ $status === 'scheduled' ? 'The post stays hidden until then, and goes live by itself.' : 'Leave blank to publish now.' }}
                    </p>
                    @error('published_at')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                @endif
            </div>

            <!-- Series -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="md:col-span-2">
                    <label for="series_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Series
                    </label>
                    <select wire:model.live="series_id" id="series_id"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                        <option value="">Not in a series</option>
                        @foreach ($seriesOptions as $seriesOption)
                            <option value="{{ $seriesOption->id }}">{{ $seriesOption->title }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        <a href="{{ route('admin.series.index') }}" target="_blank" class="underline">Manage series</a>
                    </p>
                    @error('series_id')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                @if ($series_id)
                    <div>
                        <label for="series_order" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Part number *
                        </label>
                        <input type="number" wire:model="series_order" id="series_order" min="1"
                            class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                        @error('series_order')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>

            <!-- Actions -->
            <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200 dark:border-gray-700">
                <a href="{{ route('admin.blog.index') }}"
                    class="px-6 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200">
                    Cancel
                </a>
                <button type="submit"
                    class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md font-medium transition-colors duration-200">
                    {{ $isEditing ? 'Update Post' : 'Create Post' }}
                </button>
            </div>
        </form>
    </div>
