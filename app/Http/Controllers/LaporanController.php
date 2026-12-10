<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\SubKegiatan;
use App\Models\Tujuan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        return view('laporan.index', $this->period($request));
    }

    /** Laporan 1: rekap target vs realisasi per program per triwulan. */
    public function program(Request $request): View
    {
        $period = $this->period($request);
        $programs = Program::with([
            'kegiatans.subKegiatans' => fn ($relation) => $this->filterYear($relation->getQuery(), $period['selectedYear']),
            'kegiatans.subKegiatans.targetTriwulans',
            'kegiatans.subKegiatans.realisasiTriwulans',
        ])->orderBy('kode')->get();

        $data = $programs->map(fn ($p) => [
            'program' => $p,
            'rows' => $this->agregat($this->flattenSub($p->kegiatans)),
        ]);

        return view('laporan.program', [...$period, 'data' => $data]);
    }

    /** Laporan 2: capaian per triwulan per sub kegiatan (detail). */
    public function triwulan(Request $request): View
    {
        $period = $this->period($request);
        $subs = SubKegiatan::with([
            'kegiatan.program', 'targetTriwulans', 'realisasiTriwulans',
        ])->when($period['selectedYear'] !== null, fn (Builder $query) => $query->where('tahun', $period['selectedYear']))
            ->orderBy('kode')->get();

        return view('laporan.triwulan', [...$period, 'subs' => $subs]);
    }

    /** Laporan 3: target tahunan vs total realisasi setahun per sub kegiatan. */
    public function tahunan(Request $request): View
    {
        $period = $this->period($request);
        $subs = SubKegiatan::with([
            'kegiatan.program', 'realisasiTriwulans',
        ])->when($period['selectedYear'] !== null, fn (Builder $query) => $query->where('tahun', $period['selectedYear']))
            ->orderBy('kode')->get();

        $data = $subs->map(function ($s) {
            $total = (float) $s->realisasiTriwulans->sum('realisasi');
            $target = (float) $s->target_tahunan;
            return [
                'sub' => $s,
                'total_realisasi' => $total,
                'capaian' => $target > 0 ? round($total / $target * 100, 2) : null,
            ];
        });

        return view('laporan.tahunan', [...$period, 'data' => $data]);
    }

    /** Laporan 4: rekap per tujuan/sasaran strategis. */
    public function strategis(Request $request): View
    {
        $period = $this->period($request);
        $validated = $request->validate([
            'tujuan_id' => ['sometimes', 'nullable', 'integer', 'exists:tujuans,id'],
        ]);
        $tujuanId = isset($validated['tujuan_id']) ? (int) $validated['tujuan_id'] : null;
        $tujuans = Tujuan::query()
            ->when($tujuanId !== null, fn (Builder $query) => $query->whereKey($tujuanId))
            ->with([
            'programs.kegiatans.subKegiatans' => fn ($relation) => $this->filterYear($relation->getQuery(), $period['selectedYear']),
            'programs.kegiatans.subKegiatans.targetTriwulans',
            'programs.kegiatans.subKegiatans.realisasiTriwulans',
        ])->orderBy('kode')->get();

        $data = $tujuans->map(function ($t) {
            $subs = collect();
            foreach ($t->programs as $p) {
                $subs = $subs->merge($this->flattenSub($p->kegiatans));
            }
            return ['tujuan' => $t, 'rows' => $this->agregat($subs), 'subCount' => $subs->count()];
        })->filter(fn (array $item) => $item['subCount'] > 0)->values();

        return view('laporan.strategis', [
            ...$period,
            'data' => $data,
            'tujuans' => Tujuan::orderBy('nama')->get(['id', 'nama']),
            'selectedTujuanId' => $tujuanId,
        ]);
    }

    /** Laporan 5: rekap format bahan E-SAKIP (mirip struktur Excel). */
    public function esakip(Request $request): View
    {
        $period = $this->period($request);
        $subs = SubKegiatan::with([
            'kegiatan.program.tujuan', 'targetTriwulans', 'realisasiTriwulans',
        ])->when($period['selectedYear'] !== null, fn (Builder $query) => $query->where('tahun', $period['selectedYear']))
            ->orderBy('kode')->get();

        return view('laporan.esakip', [...$period, 'subs' => $subs]);
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        $titles = [
            'program' => 'Rekap per Program',
            'triwulan' => 'Capaian per Triwulan',
            'tahunan' => 'Target vs Realisasi Tahunan',
            'strategis' => 'Rekap Sasaran Strategis',
            'esakip' => 'Bahan E-SAKIP',
        ];

        abort_unless(array_key_exists($report, $titles), 404);
        $period = $this->period($request);
        $year = $period['selectedYear'];
        $tujuanId = null;
        if ($report === 'strategis') {
            $validated = $request->validate([
                'tujuan_id' => ['sometimes', 'nullable', 'integer', 'exists:tujuans,id'],
            ]);
            $tujuanId = isset($validated['tujuan_id']) ? (int) $validated['tujuan_id'] : null;
        }

        return response()->streamDownload(function () use ($report, $year, $tujuanId): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Tidak dapat membuka aliran ekspor laporan.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            foreach ($this->exportRows($report, $year, $tujuanId) as $row) {
                fputcsv($output, $this->protectSpreadsheetText($row), ';', '"', '\\');
            }

            fclose($output);
        }, 'siremon-' . $report . '-' . ($year ?? 'semua-tahun') . '-' . now()->format('Ymd-His') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function exportRows(string $report, ?int $year, ?int $tujuanId = null): iterable
    {
        if ($report === 'program') {
            $programs = Program::with([
                'kegiatans.subKegiatans.targetTriwulans',
                'kegiatans.subKegiatans.realisasiTriwulans',
                'kegiatans.subKegiatans' => fn ($relation) => $this->filterYear($relation->getQuery(), $year),
            ])->orderBy('kode')->get();

            yield ['Kode Program', 'Program', 'Triwulan', 'Target', 'Realisasi', 'Capaian (%)'];
            foreach ($programs as $program) {
                $rows = $this->agregat($this->flattenSub($program->kegiatans));
                for ($tw = 1; $tw <= 4; $tw++) {
                    yield [
                        $program->kode ?? '-', $program->nama, 'TW ' . $tw,
                        $this->decimal($rows[$tw]['target']),
                        $this->decimal($rows[$tw]['realisasi']),
                        $rows[$tw]['capaian'] === null ? '-' : $this->decimal($rows[$tw]['capaian']),
                    ];
                }
            }

            return;
        }

        if ($report === 'triwulan') {
            $subs = SubKegiatan::with([
                'kegiatan.program', 'targetTriwulans', 'realisasiTriwulans',
            ])->when($year !== null, fn (Builder $query) => $query->where('tahun', $year))
                ->orderBy('kode')->get();

            yield ['Kode Sub Kegiatan', 'Sub Kegiatan', 'Program', 'Kegiatan', 'Triwulan', 'Target', 'Realisasi', 'Capaian (%)'];
            foreach ($subs as $sub) {
                for ($tw = 1; $tw <= 4; $tw++) {
                    $target = (float) ($sub->targetTriwulans->firstWhere('triwulan', $tw)->target ?? 0);
                    $realisasi = $sub->realisasiTriwulans->firstWhere('triwulan', $tw);
                    $capaian = $sub->capaian($tw);
                    yield [
                        $sub->kode ?? '-', $sub->nama,
                        $sub->kegiatan->program->nama ?? '-',
                        $sub->kegiatan->nama ?? '-',
                        'TW ' . $tw,
                        $this->decimal($target),
                        $realisasi?->reported_at ? $this->decimal((float) $realisasi->realisasi) : '',
                        $capaian === null ? '-' : $this->decimal($capaian),
                    ];
                }
            }

            return;
        }

        if ($report === 'tahunan') {
            $subs = SubKegiatan::with(['kegiatan.program', 'realisasiTriwulans'])
                ->when($year !== null, fn (Builder $query) => $query->where('tahun', $year))
                ->orderBy('kode')->get();

            yield ['Kode Sub Kegiatan', 'Sub Kegiatan', 'Program', 'Tahun', 'Target Tahunan', 'Total Realisasi', 'Capaian (%)'];
            foreach ($subs as $sub) {
                $total = (float) $sub->realisasiTriwulans->sum('realisasi');
                $target = (float) $sub->target_tahunan;
                yield [
                    $sub->kode ?? '-', $sub->nama,
                    $sub->kegiatan->program->nama ?? '-',
                    $sub->tahun ?? '-',
                    $this->decimal($target),
                    $this->decimal($total),
                    $target > 0 ? $this->decimal(round($total / $target * 100, 2)) : '-',
                ];
            }

            return;
        }

        if ($report === 'strategis') {
            $tujuans = Tujuan::query()
                ->when($tujuanId !== null, fn (Builder $query) => $query->whereKey($tujuanId))
                ->with([
                'programs.kegiatans.subKegiatans.targetTriwulans',
                'programs.kegiatans.subKegiatans.realisasiTriwulans',
                'programs.kegiatans.subKegiatans' => fn ($relation) => $this->filterYear($relation->getQuery(), $year),
            ])->orderBy('kode')->get();

            yield ['Kode Tujuan', 'Tujuan / Sasaran Strategis', 'Triwulan', 'Target', 'Realisasi', 'Capaian (%)'];
            foreach ($tujuans as $tujuan) {
                $subs = collect();
                foreach ($tujuan->programs as $program) {
                    $subs = $subs->merge($this->flattenSub($program->kegiatans));
                }
                if ($subs->isEmpty()) {
                    continue;
                }
                $rows = $this->agregat($subs);
                for ($tw = 1; $tw <= 4; $tw++) {
                    yield [
                        $tujuan->kode ?? '-', $tujuan->nama, 'TW ' . $tw,
                        $this->decimal($rows[$tw]['target']),
                        $this->decimal($rows[$tw]['realisasi']),
                        $rows[$tw]['capaian'] === null ? '-' : $this->decimal($rows[$tw]['capaian']),
                    ];
                }
            }

            return;
        }

        $subs = SubKegiatan::with([
            'kegiatan.program.tujuan', 'targetTriwulans', 'realisasiTriwulans',
        ])->when($year !== null, fn (Builder $query) => $query->where('tahun', $year))
            ->orderBy('kode')->get();

        yield ['Kode Sub Kegiatan', 'Tujuan / Sasaran Strategis', 'Program', 'Kegiatan', 'Sub Kegiatan', 'Sasaran', 'Indikator', 'Satuan', 'Target Tahunan', 'Triwulan', 'Target TW', 'Realisasi TW', 'Capaian (%)'];
        foreach ($subs as $sub) {
            for ($tw = 1; $tw <= 4; $tw++) {
                $target = (float) ($sub->targetTriwulans->firstWhere('triwulan', $tw)->target ?? 0);
                $realisasi = (float) ($sub->realisasiTriwulans->firstWhere('triwulan', $tw)->realisasi ?? 0);
                $capaian = $sub->capaian($tw);
                yield [
                    $sub->kode ?? '-',
                    $sub->kegiatan->program->tujuan->nama ?? '-',
                    $sub->kegiatan->program->nama ?? '-',
                    $sub->kegiatan->nama ?? '-',
                    $sub->nama, $sub->sasaran ?? '-', $sub->indikator ?? '-',
                    $sub->satuan ?? '-',
                    $this->decimal((float) $sub->target_tahunan),
                    'TW ' . $tw, $this->decimal($target), $this->decimal($realisasi),
                    $capaian === null ? '-' : $this->decimal($capaian),
                ];
            }
        }
    }

    private function decimal(float $value): string
    {
        return number_format($value, 2, ',', '');
    }

    private function protectSpreadsheetText(array $row): array
    {
        return array_map(function ($value) {
            if (is_string($value) && preg_match('/^[\s]*[=+\-@\t\r]/u', $value)) {
                return "'" . $value;
            }

            return $value;
        }, $row);
    }

    private function period(Request $request): array
    {
        $years = SubKegiatan::query()
            ->whereNotNull('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($year) => (int) $year)
            ->values();
        $defaultYear = $years->contains((int) now()->year)
            ? (int) now()->year
            : ($years->first() ?? (int) now()->year);
        $validated = $request->validate([
            'tahun' => ['sometimes', 'required', 'regex:/^(all|20[0-9]{2}|2100)$/'],
        ]);
        $year = $validated['tahun'] ?? (string) $defaultYear;
        if ($year !== 'all' && !$years->contains((int) $year) && (int) $year !== $defaultYear) {
            abort(404, 'Tahun laporan tidak tersedia.');
        }

        return [
            'years' => $years->contains($defaultYear) ? $years : $years->prepend($defaultYear)->values(),
            'reportYear' => $year,
            'selectedYear' => $year === 'all' ? null : (int) $year,
        ];
    }

    private function filterYear(Builder $query, ?int $year): Builder
    {
        return $year === null ? $query : $query->where('tahun', $year);
    }

    /** Ubah koleksi kegiatan -> koleksi datar sub kegiatan. */
    private function flattenSub(Collection $kegiatans): Collection
    {
        $out = collect();
        foreach ($kegiatans as $k) {
            $out = $out->merge($k->subKegiatans);
        }
        return $out;
    }

    /** Agregasi target/realisasi/capaian TW 1-4 dari sekumpulan sub kegiatan. */
    private function agregat(Collection $subs): array
    {
        $rows = [];
        for ($tw = 1; $tw <= 4; $tw++) {
            $target = 0;
            $realisasi = 0;
            foreach ($subs as $s) {
                $target += (float) ($s->targetTriwulans->firstWhere('triwulan', $tw)->target ?? 0);
                $realisasi += (float) ($s->realisasiTriwulans->firstWhere('triwulan', $tw)->realisasi ?? 0);
            }
            $rows[$tw] = [
                'target' => $target,
                'realisasi' => $realisasi,
                'capaian' => $target > 0 ? round($realisasi / $target * 100, 2) : null,
            ];
        }
        return $rows;
    }
}
