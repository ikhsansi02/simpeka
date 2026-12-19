<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Models\Presensi;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);

        $query = $this->attendanceQuery($filters);
        $ringkasan = [
            'total' => (clone $query)->count(),
            'hadir' => (clone $query)->where('status_kehadiran', 'Hadir')->count(),
            'terlambat' => (clone $query)->where('menit_terlambat', '>', 0)->count(),
        ];

        $presensi = $query->orderByDesc('tanggal')
            ->orderBy('pengguna_id')
            ->paginate(15)
            ->withQueryString();

        $karyawan = Pengguna::where('role', 'karyawan')->orderBy('nama')->get(['id', 'nama']);

        return view('admin.laporan.index', compact('presensi', 'karyawan', 'filters', 'ringkasan'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $query = $this->attendanceQuery($filters)
            ->orderBy('tanggal')
            ->orderBy('pengguna_id');

        $filename = 'laporan-presensi-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            // UTF-8 BOM helps Microsoft Excel recognize Indonesian text correctly.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Tanggal', 'Nama Karyawan', 'Email', 'Jam Masuk', 'Jam Pulang',
                'Status Kehadiran', 'Menit Terlambat',
            ], ';');

            $query->chunk(500, function ($records) use ($output) {
                foreach ($records as $record) {
                    fputcsv($output, [
                        $record->tanggal?->format('d-m-Y') ?? '',
                        $this->safeSpreadsheetValue($record->pengguna?->nama ?? ''),
                        $this->safeSpreadsheetValue($record->pengguna?->email ?? ''),
                        $record->waktu_masuk?->format('H:i:s') ?? '',
                        $record->waktu_pulang?->format('H:i:s') ?? '',
                        $record->status_kehadiran,
                        $record->menit_terlambat,
                    ], ';');
                }
            });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'pengguna_id' => ['nullable', 'integer', 'exists:pengguna,id'],
        ]);
    }

    private function attendanceQuery(array $filters)
    {
        return Presensi::query()
            ->with('pengguna')
            ->when($filters['tanggal_mulai'] ?? null, fn ($query, $date) => $query->whereDate('tanggal', '>=', $date))
            ->when($filters['tanggal_selesai'] ?? null, fn ($query, $date) => $query->whereDate('tanggal', '<=', $date))
            ->when($filters['pengguna_id'] ?? null, fn ($query, $id) => $query->where('pengguna_id', $id));
    }

    private function safeSpreadsheetValue(string $value): string
    {
        // Prevent CSV formula injection when a cell starts with a formula marker.
        return preg_match('/^[=+\-@\t\r]/u', $value) ? "'" . $value : $value;
    }
}
