@props(['nada' => 'abu'])
@php
    $kelas = [
        'hijau' => 'bg-success-bg text-success',
        'kuning' => 'bg-warn-bg text-warn',
        'merah' => 'bg-danger-bg text-danger',
        'biru' => 'bg-pill text-pill-text',
        'abu' => 'bg-line text-muted',
    ][$nada] ?? 'bg-line text-muted';
@endphp
<span {{ $attributes->class(['inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-bold', $kelas]) }}>{{ $slot }}</span>