@props(['post'])

{{-- Reading time and, when the words were edited well after publishing, the date they were updated. --}}

<span>{{ $post->readingMinutes() }} min read</span>
@if ($updated = $post->updatedDate())
    <span aria-hidden="true">·</span>
    <span>Updated <time datetime="{{ $updated->toDateString() }}">{{ $updated->format('j M Y') }}</time></span>
@endif
