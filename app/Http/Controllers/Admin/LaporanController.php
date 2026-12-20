<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cuti;
use App\Models\Pengguna;
use App\Models\Presensi;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validatedAttendanceFilters($request);
        $query = $this->attendanceQuery($filters);
        $ringkasan = [
            'total' => (clone $query)->count(),
            'hadir' => (clone $query)->where('status_kehadiran', 'Hadir')->count(),
            'terlambat' => (clone $query)->where('menit_terlambat', '>', 0)->count(),
        ];
        $presensi = $query->orderByDesc('tanggal')->orderBy('pengguna_id')->paginate(15)->withQueryString();
        $karyawan = Pengguna::where('role', 'karyawan')->orderBy('nama')->get(['id', 'nama']);

        return view('admin.laporan.index', compact('presensi', 'karyawan', 'filters', 'ringkasan'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedAttendanceFilters($request);
        $query = $this->attendanceQuery($filters)->orderBy('tanggal')->orderBy('pengguna_id');
        $filename = 'laporan-presensi-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Tanggal', 'Nama Karyawan', 'Email', 'Jam Masuk', 'Jam Pulang',
                'Status Kehadiran', 'Menit Terlambat', 'Diverifikasi Oleh',
                'Waktu Verifikasi', 'Catatan Verifikasi',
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
                        $this->safeSpreadsheetValue($record->verifikator?->nama ?? ''),
                        $record->diverifikasi_pada?->format('d-m-Y H:i:s') ?? '',
                        $this->safeSpreadsheetValue($record->catatan_verifikasi ?? ''),
                    ], ';');
                }
            });
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function cuti(Request $request)
    {
        $filters = $this->validatedLeaveFilters($request);
        $query = $this->leaveQuery($filters);
        $ringkasan = [
            'total' => (clone $query)->count(),
            'menunggu' => (clone $query)->where('status', 'Menunggu')->count(),
            'disetujui' => (clone $query)->where('status', 'Disetujui')->count(),
            'ditolak' => (clone $query)->where('status', 'Ditolak')->count(),
        ];
        $cuti = $query->orderByDesc('tanggal_diajukan')->paginate(15)->withQueryString();
        $karyawan = Pengguna::where('role', 'karyawan')->orderBy('nama')->get(['id', 'nama']);

        return view('admin.laporan.cuti', compact('cuti', 'karyawan', 'filters', 'ringkasan'));
    }

    public function exportCuti(Request $request): StreamedResponse
    {
        $filters = $this->validatedLeaveFilters($request);
        $query = $this->leaveQuery($filters)->orderBy('tanggal_diajukan')->orderBy('pengguna_id');
        $filename = 'laporan-cuti-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Tanggal Pengajuan', 'Nama Karyawan', 'Email', 'Tanggal Mulai',
                'Tanggal Selesai', 'Alasan', 'Status', 'Catatan Admin',
            ], ';');

            $query->chunk(500, function ($records) use ($output) {
                foreach ($records as $record) {
                    fputcsv($output, [
                        $record->tanggal_diajukan?->format('d-m-Y H:i') ?? '',
                        $this->safeSpreadsheetValue($record->pengguna?->nama ?? ''),
                        $this->safeSpreadsheetValue($record->pengguna?->email ?? ''),
                        $record->tanggal_mulai?->format('d-m-Y') ?? '',
                        $record->tanggal_selesai?->format('d-m-Y') ?? '',
                        $this->safeSpreadsheetValue($record->alasan ?? ''),
                        $record->status,
                        $this->safeSpreadsheetValue($record->catatan_admin ?? ''),
                    ], ';');
                }
            });
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validatedAttendanceFilters(Request $request): array
    {
        return $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'pengguna_id' => ['nullable', 'integer', 'exists:pengguna,id'],
        ]);
    }

    private function validatedLeaveFilters(Request $request): array
    {
        return $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'pengguna_id' => ['nullable', 'integer', 'exists:pengguna,id'],
            'status' => ['nullable', 'in:Menunggu,Disetujui,Ditolak'],
        ]);
    }

    private function attendanceQuery(array $filters)
    {
        return Presensi::query()->with(['pengguna', 'verifikator'])
            ->when($filters['tanggal_mulai'] ?? null, fn ($query, $date) => $query->whereDate('tanggal', '>=', $date))
            ->when($filters['tanggal_selesai'] ?? null, fn ($query, $date) => $query->whereDate('tanggal', '<=', $date))
            ->when($filters['pengguna_id'] ?? null, fn ($query, $id) => $query->where('pengguna_id', $id));
    }

    private function leaveQuery(array $filters)
    {
        return Cuti::query()->with('pengguna')
            ->when($filters['tanggal_mulai'] ?? null, fn ($query, $date) => $query->whereDate('tanggal_diajukan', '>=', $date))
            ->when($filters['tanggal_selesai'] ?? null, fn ($query, $date) => $query->whereDate('tanggal_diajukan', '<=', $date))
            ->when($filters['pengguna_id'] ?? null, fn ($query, $id) => $query->where('pengguna_id', $id))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status));
    }

    private function safeSpreadsheetValue(string $value): string
    {
        return preg_match('/^(?:[\x00-\x20\p{Z}]*[=+\-@]|[\t\r\n])/u', $value) ? "'" . $value : $value;
    }
}
