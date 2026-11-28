{{-- Rein visueller Switch (56×32). Zustand über Alpine-Ausdruck `on`. --}}
@props(['on'])
<span aria-hidden="true" class="flex h-8 w-14 flex-none items-center rounded-full p-[3px]"
    :class="({{ $on }}) ? 'justify-end bg-jade' : 'justify-start bg-raised shadow-[inset_0_0_0_1px_var(--line)]'">
    <span class="size-[26px] rounded-full" :class="({{ $on }}) ? 'bg-white' : 'bg-muted'"></span>
</span>
