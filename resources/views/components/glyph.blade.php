{{-- Linien-Icon. filled = nur Fläche, solid = Fläche + Strich (z. B. „Überspringen“). --}}
@props(['name' => null, 'd' => null, 'size' => 24, 'stroke' => 2, 'filled' => false, 'solid' => false])
<svg viewBox="0 0 24 24" width="{{ $size }}" height="{{ $size }}" aria-hidden="true" focusable="false"
    {{ $attributes->class([
        'flex-none',
        'fill-current' => $filled || $solid,
        'fill-none' => ! $filled && ! $solid,
        'stroke-none' => $filled,
        'stroke-current' => ! $filled,
    ]) }}
    @unless ($filled) stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round" @endunless>
    <path d="{{ $d ?? \App\Support\Glyphs::path($name) }}"></path>
</svg>
