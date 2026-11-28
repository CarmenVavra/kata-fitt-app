{{-- Gürtel- und Serien-Badge der Topbar. Daten kommen vom AppLayoutComposer. --}}
@props(['belt', 'streak', 'compact' => false])
<span class="{{ $compact ? 'h-10 gap-2 pl-2.5 pr-3.5 text-sm' : 'h-11 gap-2.5 pl-3 pr-4 text-[15px]' }} inline-flex items-center rounded-full bg-gold-soft font-bold text-gold-ink">
    <span class="{{ $compact ? 'h-2 w-[22px]' : 'h-[9px] w-6' }} {{ $belt['swatch'] }} rounded-[2px] border border-[rgba(128,128,128,.5)]" aria-hidden="true"></span>
    {{ $belt['long'] }} · {{ $belt['kyu'] }}
</span>
<span class="{{ $compact ? 'h-10 gap-1.5 pl-3 pr-3.5 text-sm' : 'h-11 gap-2 pl-3.5 pr-4 text-[15px]' }} inline-flex items-center rounded-full bg-jade-soft font-bold text-jade-ink">
    <x-glyph name="flame" :size="$compact ? 18 : 20" />
    {{ $streak }} {{ $streak === 1 ? 'Tag' : 'Tage' }} Serie
</span>
