<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogAktivitasController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'pengguna' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', Rule::in(['Tambah', 'Ubah', 'Hapus', 'Pulihkan', 'Login'])],
            'tanggal' => ['nullable', 'date'],
        ]);

        $logs = $this->filteredQuery($validated)
            ->latest()
            ->take(250)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'pengguna' => $log->pengguna,
                'peran' => $log->peran,
                'aktivitas' => $log->aktivitas,
                'objek' => $log->objek,
                'jenis' => $log->jenis,
                'tgl' => $log->created_at?->timezone('Asia/Jakarta')->format('Y-m-d') ?? '-',
                'waktu' => $log->created_at?->timezone('Asia/Jakarta')->format('H.i') ?? '-',
                'metadata' => $log->metadata,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Daftar log aktivitas berhasil diambil.',
            'data' => $logs,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'pengguna' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', Rule::in(['Tambah', 'Ubah', 'Hapus', 'Pulihkan', 'Login'])],
            'tanggal' => ['nullable', 'date'],
        ]);

        $logs = $this->filteredQuery($validated)->latest()->get();

        $fileName = 'log-aktivitas-'.now('Asia/Jakarta')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($logs): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Waktu', 'Pengguna', 'Peran', 'Jenis Aksi', 'Objek', 'Aktivitas']);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $this->sanitizeCsvCell($log->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') ?? '-'),
                    $this->sanitizeCsvCell((string) $log->pengguna),
                    $this->sanitizeCsvCell((string) $log->peran),
                    $this->sanitizeCsvCell((string) $log->jenis),
                    $this->sanitizeCsvCell((string) $log->objek),
                    $this->sanitizeCsvCell((string) $log->aktivitas),
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function filteredQuery(array $filters): Builder
    {
        $keyword = isset($filters['q']) ? trim((string) $filters['q']) : '';

        return ActivityLog::query()
            ->when($keyword !== '', function (Builder $q) use ($keyword): void {
                $q->where(function (Builder $sub) use ($keyword): void {
                    $sub->where('aktivitas', 'like', "%{$keyword}%")
                        ->orWhere('objek', 'like', "%{$keyword}%");
                });
            })
            ->when(
                ! empty($filters['pengguna']) && $filters['pengguna'] !== 'semua',
                fn (Builder $q): Builder => $q->where('pengguna', $filters['pengguna'])
            )
            ->when(
                ! empty($filters['jenis']) && $filters['jenis'] !== 'semua',
                fn (Builder $q): Builder => $q->where('jenis', $filters['jenis'])
            )
            ->when(
                ! empty($filters['tanggal']),
                function (Builder $q) use ($filters): Builder {
                    $appTimezone = (string) config('app.timezone', 'UTC');
                    $start = Carbon::parse((string) $filters['tanggal'], 'Asia/Jakarta')->startOfDay()->setTimezone($appTimezone);
                    $end = Carbon::parse((string) $filters['tanggal'], 'Asia/Jakarta')->endOfDay()->setTimezone($appTimezone);

                    return $q->whereBetween('created_at', [$start, $end]);
                }
            );
    }

    protected function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
