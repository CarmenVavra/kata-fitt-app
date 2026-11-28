<div x-data="themeSwitch" role="group" aria-label="Darstellung wählen"
    {{ $attributes->class('flex gap-0.5 rounded-full border border-line bg-raised p-[3px]') }}>
    <button type="button" @click="set('dark')" :aria-pressed="theme === 'dark'" aria-label="Dark Mode"
        class="flex size-[42px] cursor-pointer items-center justify-center rounded-full border-0 text-muted"
        :class="theme === 'dark' ? 'bg-brand !text-white' : 'bg-transparent'">
        <x-glyph name="moon" :size="20" />
    </button>
    <button type="button" @click="set('light')" :aria-pressed="theme === 'light'" aria-label="Light Mode"
        class="flex size-[42px] cursor-pointer items-center justify-center rounded-full border-0 text-muted"
        :class="theme === 'light' ? 'bg-brand !text-white' : 'bg-transparent'">
        <x-glyph name="sun" :size="20" />
    </button>
</div>
