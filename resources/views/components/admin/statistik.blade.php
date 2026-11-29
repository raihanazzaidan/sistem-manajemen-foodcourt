@props(['label', 'nilai', 'catatan' => null, 'nada' => 'hijau'])
<div class="rounded-2xl bg-white p-5 ring-1 ring-line">
    <p class="text-xs text-muted">{{ $label }}</p>
    <p class="mt-2 text-3xl font-semibold text-navy">{{ $nilai }}</p>
    @if ($catatan)
        <p @class(['mt-2 text-[11px] font-medium', 'text-success' => $nada === 'hijau', 'text-warn' => $nada === 'kuning', 'text-muted' => $nada === 'abu'])>{{ $catatan }}</p>
    @endif
</div>