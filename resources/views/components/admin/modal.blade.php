
@props(['nama', 'judul', 'lebar' => 'max-w-md'])
<div x-show="modal === '{{ $nama }}'" x-cloak x-transition.opacity
     class="fixed inset-0 z-50 grid place-items-center overflow-y-auto bg-ink/40 p-4"
     @keydown.escape.window="modal = null" role="dialog" aria-modal="true" aria-label="{{ $judul }}">
    <div @click.outside="modal = null" class="w-full {{ $lebar }} rounded-2xl bg-white p-6 shadow-2xl">
        <div class="mb-4 flex items-start justify-between gap-4">
            <h2 class="text-lg font-medium text-navy">{{ $judul }}</h2>
            <button type="button" @click="modal = null" class="text-xl leading-none text-muted hover:text-ink" aria-label="Tutup">&times;</button>
        </div>
        {{ $slot }}
    </div>
</div>