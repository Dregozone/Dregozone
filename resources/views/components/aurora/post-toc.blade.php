@props(['headings'])

<ol {{ $attributes->merge(['class' => 'space-y-2 text-sm leading-snug']) }}>
    @foreach ($headings as $heading)
        <li @class(['pl-4' => $heading['level'] === 3])>
            <a href="#{{ $heading['id'] }}" class="text-mute transition-colors hover:text-glow-cyan">{{ $heading['text'] }}</a>
        </li>
    @endforeach
</ol>
