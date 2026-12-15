<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InertiaPengumumanController extends Controller
{
    public function index(): Response
    {
        $pengumumans = Pengumuman::query()
            ->latest()
            ->get()
            ->map(fn (Pengumuman $item): array => [
                'id' => $item->id,
                'judul' => $item->judul,
                'isi' => $item->isi,
                'mulai' => $item->mulai?->format('Y-m-d') ?? '',
                'selesai' => $item->selesai?->format('Y-m-d') ?? '',
            ])
            ->values();

        return Inertia::render('Admin/Pengumuman', [
            'pengumumans' => $pengumumans,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:5000'],
            'mulai' => ['nullable', 'date'],
            'selesai' => ['nullable', 'date', Rule::when($request->filled('mulai'), ['after_or_equal:mulai'])],
        ], [
            'selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        $pengumuman = Pengumuman::query()->create([
            'judul' => $validated['judul'],
            'isi' => $validated['isi'],
            'mulai' => $validated['mulai'] ?? null,
            'selesai' => $validated['selesai'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        ActivityLogger::log(
            'Tambah',
            'Pengumuman',
            "Menerbitkan pengumuman \"{$pengumuman->judul}\"",
            $request->user(),
            ['pengumuman_id' => $pengumuman->id]
        );

        return back()->with('success', 'Pengumuman berhasil dibuat.');
    }

    public function update(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:5000'],
            'mulai' => ['nullable', 'date'],
            'selesai' => ['nullable', 'date', Rule::when($request->filled('mulai'), ['after_or_equal:mulai'])],
        ], [
            'selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        $pengumuman->update([
            'judul' => $validated['judul'],
            'isi' => $validated['isi'],
            'mulai' => $validated['mulai'] ?? null,
            'selesai' => $validated['selesai'] ?? null,
        ]);

        ActivityLogger::log(
            'Ubah',
            'Pengumuman',
            "Memperbarui pengumuman \"{$pengumuman->judul}\"",
            $request->user(),
            ['pengumuman_id' => $pengumuman->id]
        );

        return back()->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $judul = $pengumuman->judul;
        $id = $pengumuman->id;
        $pengumuman->delete();

        ActivityLogger::log(
            'Hapus',
            'Pengumuman',
            "Menghapus pengumuman \"{$judul}\"",
            $request->user(),
            ['pengumuman_id' => $id]
        );

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }
}
