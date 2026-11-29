@props(['href' => '/', 'terang' => false])
<a href="{{ $href }}" {{ $attributes->class('inline-flex items-center gap-2.5') }}>
    <span @class([
        'relative grid size-10 place-items-center rounded-xl text-lg font-extrabold',
        'bg-navy text-brand' => ! $terang,
        'bg-brand text-navy' => $terang,
    ])>
        U
        <span @class(['absolute inset-x-0 bottom-0 h-1 rounded-b-xl', 'bg-brand' => ! $terang, 'bg-navy/30' => $terang])></span>
    </span>
    <span class="leading-none">
        <span @class(['block text-[17px] font-extrabold', 'text-navy' => ! $terang, 'text-white' => $terang])>Foodcourt</span>
        <span @class(['mt-0.5 block text-[9px] font-bold tracking-[0.25em]', 'text-navy' => ! $terang, 'text-white/70' => $terang])>UNESA</span>
    </span>
</a>