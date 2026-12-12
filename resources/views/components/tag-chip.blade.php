@props(['tag'])
<span {{ $attributes->merge(['class' => 'tag-chip']) }} style="background-color: {{ $tag->color }}">{{ $tag->name }}</span>
