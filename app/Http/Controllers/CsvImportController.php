<?php

namespace App\Http\Controllers;

use App\Models\Kegiatan;
use App\Models\Program;
use App\Models\RealisasiTriwulan;
use App\Models\SubKegiatan;
use App\Models\TargetTriwulan;
use App\Models\Tujuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CsvImportController extends Controller
{
    private const MAX_ROWS = 2000;

    private const SCHEMAS = [
        'tujuan' => [
            'label' => 'Tujuan',
            'headers' => ['kode', 'nama'],
            'rules' => ['kode' => 'required|string|max:50', 'nama' => 'required|string|max:255'],
        ],
        'program' => [
            'label' => 'Program',
            'headers' => ['kode', 'nama', 'tujuan_kode', 'sasaran'],
            'rules' => ['kode' => 'required|string|max:50', 'nama' => 'required|string|max:255', 'tujuan_kode' => 'required|string|max:50', 'sasaran' => 'nullable|string'],
        ],
        'kegiatan' => [
            'label' => 'Kegiatan',
            'headers' => ['kode', 'nama', 'program_kode', 'sasaran'],
            'rules' => ['kode' => 'required|string|max:50', 'nama' => 'required|string|max:255', 'program_kode' => 'required|string|max:50', 'sasaran' => 'nullable|string'],
        ],
        'sub_kegiatan' => [
            'label' => 'Sub kegiatan',
            'headers' => ['kode', 'nama', 'kegiatan_kode', 'sasaran', 'indikator', 'satuan', 'target_tahunan', 'tahun'],
            'rules' => ['kode' => 'required|string|max:50', 'nama' => 'required|string|max:255', 'kegiatan_kode' => 'required|string|max:50', 'sasaran' => 'nullable|string', 'indikator' => 'nullable|string|max:255', 'satuan' => 'nullable|string|max:50', 'target_tahunan' => 'nullable|numeric|min:0', 'tahun' => 'nullable|integer|between:2000,2100'],
        ],
        'triwulan' => [
            'label' => 'Target dan realisasi triwulan',
            'headers' => ['sub_kegiatan_kode', 'tahun', 'triwulan', 'target', 'realisasi', 'keterangan'],
            'rules' => ['sub_kegiatan_kode' => 'required|string|max:50', 'tahun' => 'required|integer|between:2000,2100', 'triwulan' => 'required|integer|between:1,4', 'target' => 'nullable|numeric|min:0', 'realisasi' => 'nullable|numeric|min:0', 'keterangan' => 'nullable|string|max:255'],
        ],
    ];

    public function index(Request $request): View
    {
        return view('import.index', [
            'preview' => $request->session()->get('csv_import_preview'),
            'schemas' => self::SCHEMAS,
        ]);
    }

    public function template(string $type): StreamedResponse
    {
        abort_unless(array_key_exists($type, self::SCHEMAS), 404);
        $headers = self::SCHEMAS[$type]['headers'];

        return response()->streamDownload(function () use ($headers): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Tidak dapat membuat template CSV.');
            }
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers, ';', '"', '');
            fclose($output);
        }, 'template-siremon-' . $type . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function preview(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:' . implode(',', array_keys(self::SCHEMAS))],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $type = $validated['type'];
        $schema = self::SCHEMAS[$type];
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['file' => 'File CSV tidak dapat dibaca.']);
        }

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                return back()->withErrors(['file' => 'File CSV kosong.']);
            }
            $delimiter = $this->detectDelimiter($firstLine);
            rewind($handle);
            $headers = fgetcsv($handle, 0, $delimiter, '"', '');
            if (!is_array($headers)) {
                return back()->withErrors(['file' => 'Baris header CSV tidak valid.']);
            }
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
            $headers = array_map(fn ($header) => strtolower(trim((string) $header)), $headers);

            if ($headers !== $schema['headers']) {
                return back()->withErrors([
                    'file' => 'Header tidak sesuai. Urutan kolom yang diperlukan: ' . implode(', ', $schema['headers']) . '.',
                ]);
            }

            $rows = [];
            $errors = [];
            $seen = [];
            $line = 1;
            while (($values = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $line++;
                if (count($rows) >= self::MAX_ROWS) {
                    $errors[] = 'Maksimal ' . self::MAX_ROWS . ' baris data per impor.';
                    break;
                }
                if ($values === [null] || (count($values) === 1 && trim((string) $values[0]) === '')) {
                    continue;
                }
                if (count($values) !== count($headers)) {
                    $errors[] = "Baris {$line}: jumlah kolom tidak sesuai header.";
                    continue;
                }

                $row = array_combine($headers, array_map(fn ($value) => trim((string) $value), $values));
                $validator = Validator::make($row, $schema['rules']);
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = "Baris {$line}: {$message}";
                }
                if ($validator->fails()) {
                    continue;
                }

                $identity = $type === 'triwulan'
                    ? implode('|', [$row['sub_kegiatan_kode'], $row['tahun'], $row['triwulan']])
                    : $row['kode'];
                if (isset($seen[$identity])) {
                    $errors[] = "Baris {$line}: data kunci {$identity} muncul lebih dari sekali dalam file.";
                }
                $seen[$identity] = true;

                $referenceError = $this->validateReference($type, $row);
                if ($referenceError !== null) {
                    $errors[] = "Baris {$line}: {$referenceError}";
                }
                $rows[] = $row;
            }
        } finally {
            fclose($handle);
        }

        if ($rows === []) {
            $errors[] = 'Tidak ditemukan baris data untuk diimpor.';
        }

        $request->session()->put('csv_import_preview', [
            'type' => $type,
            'rows' => $rows,
            'errors' => $errors,
            'created_at' => now()->timestamp,
        ]);

        return redirect()->route('import.index');
    }

    public function apply(Request $request): RedirectResponse
    {
        $preview = $request->session()->get('csv_import_preview');
        if (!is_array($preview) || !isset($preview['type'], $preview['rows'], $preview['errors'])) {
            return redirect()->route('import.index')->withErrors(['import' => 'Pratinjau impor tidak ditemukan. Unggah ulang file CSV.']);
        }
        if ($preview['errors'] !== []) {
            return redirect()->route('import.index')->withErrors(['import' => 'Perbaiki seluruh kesalahan yang tampil sebelum menerapkan impor.']);
        }
        if (now()->timestamp - $preview['created_at'] > 1800) {
            $request->session()->forget('csv_import_preview');
            return redirect()->route('import.index')->withErrors(['import' => 'Pratinjau impor sudah kedaluwarsa. Unggah ulang file CSV.']);
        }

        $type = $preview['type'];
        if (!array_key_exists($type, self::SCHEMAS)) {
            abort(422, 'Tipe impor tidak dikenal.');
        }

        try {
            DB::transaction(function () use ($type, $preview): void {
                foreach ($preview['rows'] as $row) {
                    $this->importRow($type, $row);
                }
            });
        } catch (Throwable $exception) {
            report($exception);
            return redirect()->route('import.index')
                ->withErrors(['import' => 'Impor dibatalkan karena terjadi kesalahan. Tidak ada baris yang disimpan.']);
        }

        $request->session()->forget('csv_import_preview');
        return redirect()->route('import.index')->with('success', count($preview['rows']) . ' baris berhasil diimpor.');
    }

    public function discard(Request $request): RedirectResponse
    {
        $request->session()->forget('csv_import_preview');
        return redirect()->route('import.index')->with('success', 'Pratinjau impor dibatalkan.');
    }

    private function detectDelimiter(string $line): string
    {
        $counts = [];
        foreach ([',', ';', "\t"] as $delimiter) {
            $counts[$delimiter] = count(str_getcsv($line, $delimiter));
        }
        arsort($counts);
        return (string) array_key_first($counts);
    }

    private function validateReference(string $type, array $row): ?string
    {
        $model = match ($type) {
            'program' => Tujuan::class,
            'kegiatan' => Program::class,
            'sub_kegiatan' => Kegiatan::class,
            'triwulan' => SubKegiatan::class,
            default => null,
        };
        if ($model === null) {
            return null;
        }

        $code = $row[match ($type) {
            'program' => 'tujuan_kode',
            'kegiatan' => 'program_kode',
            'sub_kegiatan' => 'kegiatan_kode',
            default => 'sub_kegiatan_kode',
        }];
        $query = $model::where('kode', $code);
        if ($type === 'triwulan') {
            $query->where('tahun', $row['tahun']);
        }
        $matches = $query->count();
        if ($matches !== 1) {
            return $matches === 0
                ? "kode induk {$code} tidak ditemukan."
                : "kode induk {$code} tidak unik; pastikan kode induk hanya digunakan satu kali.";
        }

        return null;
    }

    private function importRow(string $type, array $row): void
    {
        if ($type === 'tujuan') {
            Tujuan::updateOrCreate(['kode' => $row['kode']], ['nama' => $row['nama']]);
            return;
        }
        if ($type === 'program') {
            $parent = Tujuan::where('kode', $row['tujuan_kode'])->sole();
            Program::updateOrCreate(
                ['kode' => $row['kode']],
                ['tujuan_id' => $parent->id, 'nama' => $row['nama'], 'sasaran' => $row['sasaran'] ?: null],
            );
            return;
        }
        if ($type === 'kegiatan') {
            $parent = Program::where('kode', $row['program_kode'])->sole();
            Kegiatan::updateOrCreate(
                ['kode' => $row['kode']],
                ['program_id' => $parent->id, 'nama' => $row['nama'], 'sasaran' => $row['sasaran'] ?: null],
            );
            return;
        }
        if ($type === 'sub_kegiatan') {
            $parent = Kegiatan::where('kode', $row['kegiatan_kode'])->sole();
            SubKegiatan::updateOrCreate(
                ['kode' => $row['kode']],
                [
                    'kegiatan_id' => $parent->id, 'nama' => $row['nama'],
                    'sasaran' => $row['sasaran'] ?: null, 'indikator' => $row['indikator'] ?: null,
                    'satuan' => $row['satuan'] ?: null, 'target_tahunan' => $row['target_tahunan'] ?: 0,
                    'tahun' => $row['tahun'] ?: null,
                ],
            );
            return;
        }

        $sub = SubKegiatan::where('kode', $row['sub_kegiatan_kode'])->where('tahun', $row['tahun'])->sole();
        $keys = ['sub_kegiatan_id' => $sub->id, 'triwulan' => (int) $row['triwulan']];
        TargetTriwulan::updateOrCreate($keys, ['target' => $row['target'] === '' ? 0 : $row['target']]);
        $reportedAt = $row['realisasi'] !== '' || $row['keterangan'] !== '' ? now() : null;
        RealisasiTriwulan::updateOrCreate($keys, [
            'realisasi' => $row['realisasi'] === '' ? 0 : $row['realisasi'],
            'keterangan' => $row['keterangan'] ?: null,
            'reported_at' => $reportedAt,
        ]);
    }
}
