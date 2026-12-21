<?php

namespace App\Http\Controllers;

use App\Models\Kegiatan;
use App\Models\Program;
use App\Models\SubKegiatan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $years = SubKegiatan::query()
            ->whereNotNull('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($year) => (int) $year)
            ->values();

        $defaultYear = (int) now()->year;
        if (!$years->contains($defaultYear)) {
            $years->prepend($defaultYear);
        }

        $validated = $request->validate([
            'tahun' => ['sometimes', 'required', 'integer', 'between:2000,2100'],
            'triwulan' => ['sometimes', 'required', 'in:all,1,2,3,4'],
        ]);
        $tahun = (int) ($validated['tahun'] ?? $defaultYear);
        $triwulan = $validated['triwulan'] ?? 'all';

        $subKegiatanTahun = fn (Builder $query) => $query->where('tahun', $tahun);
        $jmlProgram = Program::whereHas('kegiatans.subKegiatans', $subKegiatanTahun)->count();
        $jmlKegiatan = Kegiatan::whereHas('subKegiatans', $subKegiatanTahun)->count();
        $subs = SubKegiatan::with(['targetTriwulans', 'realisasiTriwulans'])
            ->where('tahun', $tahun)
            ->get();

        $rataTw = [];
        $dilaporkanTw = [];
        $targetTersediaTw = [];
        for ($tw = 1; $tw <= 4; $tw++) {
            $capaians = $subs->map(fn ($s) => $s->capaian($tw))
                ->filter(fn ($c) => $c !== null);
            $rataTw[$tw] = $capaians->count() ? round($capaians->avg(), 2) : null;
            $targetTersediaTw[$tw] = $subs->filter(fn ($sub) => $sub->targetTriwulan($tw) !== null)->count();
            $dilaporkanTw[$tw] = $subs->filter(fn ($sub) => $sub->realisasiTriwulans
                ->firstWhere('triwulan', $tw)?->reported_at !== null
                && $sub->targetTriwulan($tw) !== null)->count();
        }

        $jmlSub = $subs->count();
        $triwulans = $triwulan === 'all' ? range(1, 4) : [(int) $triwulan];
        $labelTriwulan = ['I', 'II', 'III', 'IV'];
        $reportReminders = [];
        $qualityWarnings = [
            'targetMismatch' => [],
            'duplicateCodes' => [],
            'incompleteSubActivities' => [],
        ];
        foreach ($triwulans as $tw) {
            $dueDate = match ($tw) {
                1 => Carbon::create($tahun, 4, 10),
                2 => Carbon::create($tahun, 7, 10),
                3 => Carbon::create($tahun, 10, 10),
                4 => Carbon::create($tahun + 1, 1, 10),
            };
            $unreported = $subs->filter(fn ($sub) => $sub->realisasiTriwulans
                ->firstWhere('triwulan', $tw)?->reported_at === null);
            if (now()->startOfDay()->greaterThan($dueDate) && $unreported->isNotEmpty()) {
                $reportReminders[] = [
                    'triwulan' => $tw,
                    'dueDate' => $dueDate,
                    'count' => $unreported->count(),
                ];
            }
        }

        foreach ($subs as $sub) {
            $targetTriwulan = (float) $sub->targetTriwulans->sum('target');
            $targetTriwulanIv = $sub->targetTriwulans->firstWhere('triwulan', 4)?->target;
            $targetTahunan = (float) $sub->target_tahunan;
            $matchesQuarterlyTotals = abs($targetTriwulan - $targetTahunan) <= 0.01;
            $matchesCumulativeTarget = $targetTriwulanIv !== null
                && abs((float) $targetTriwulanIv - $targetTahunan) <= 0.01;

            if (! $matchesQuarterlyTotals && ! $matchesCumulativeTarget) {
                $qualityWarnings['targetMismatch'][] = [
                    'id' => $sub->id,
                    'nama' => $sub->nama,
                    'tahunan' => $targetTahunan,
                    'triwulan' => $targetTriwulan,
                    'triwulanIv' => $targetTriwulanIv === null ? null : (float) $targetTriwulanIv,
                ];
            }

            $missingFields = [];
            foreach (['kode' => 'kode', 'indikator' => 'indikator', 'satuan' => 'satuan'] as $field => $label) {
                if (trim((string) $sub->{$field}) === '') {
                    $missingFields[] = $label;
                }
            }
            if ($missingFields !== []) {
                $qualityWarnings['incompleteSubActivities'][] = [
                    'nama' => $sub->nama,
                    'missing' => $missingFields,
                ];
            }
        }

        $codeTables = [
            'Tujuan' => ['table' => 'tujuans', 'route' => 'tujuan.index'],
            'Program' => ['table' => 'programs', 'route' => 'program.index'],
            'Kegiatan' => ['table' => 'kegiatans', 'route' => 'kegiatan.index'],
            'Subkegiatan' => ['table' => 'sub_kegiatans', 'route' => 'sub-kegiatan.index'],
        ];
        foreach ($codeTables as $label => $config) {
            $query = DB::table($config['table'])
                ->select('kode')
                ->selectRaw('COUNT(*) as total')
                ->whereNotNull('kode')
                ->whereRaw("TRIM(kode) <> ''");
            if ($config['table'] === 'sub_kegiatans') {
                $query->where('tahun', $tahun);
            }

            $duplicates = $query
                ->groupBy('kode')
                ->havingRaw('COUNT(*) > 1')
                ->get();
            if ($duplicates->isNotEmpty()) {
                $qualityWarnings['duplicateCodes'][] = [
                    'label' => $label,
                    'route' => $config['route'],
                    'count' => $duplicates->count(),
                    'items' => $duplicates->take(20),
                    'hasMore' => $duplicates->count() > 20,
                ];
            }
        }

        foreach (['targetMismatch', 'incompleteSubActivities'] as $category) {
            $warnings = $qualityWarnings[$category];
            $qualityWarnings[$category] = [
                'count' => count($warnings),
                'items' => array_slice($warnings, 0, 20),
                'hasMore' => count($warnings) > 20,
            ];
        }

        return view('dashboard', compact(
            'jmlProgram',
            'jmlKegiatan',
            'jmlSub',
            'rataTw',
            'dilaporkanTw',
            'targetTersediaTw',
            'years',
            'tahun',
            'triwulan',
            'triwulans',
            'labelTriwulan',
            'reportReminders',
            'qualityWarnings',
        ));
    }
}
