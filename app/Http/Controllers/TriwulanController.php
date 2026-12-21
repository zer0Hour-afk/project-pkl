<?php

namespace App\Http\Controllers;

use App\Models\RealisasiTriwulan;
use App\Models\SubKegiatan;
use App\Models\TargetTriwulan;
use App\Models\TriwulanPeriodLock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TriwulanController extends Controller
{
    /** Daftar subkegiatan beserta target/realisasi/capaian per triwulan. */
    public function index(): View
    {
        $subKegiatans = SubKegiatan::with([
            'kegiatan.program', 'targetTriwulans', 'realisasiTriwulans',
        ])->orderBy('kode')->paginate(10);
        $hasSubKegiatans = SubKegiatan::exists();
        $years = SubKegiatan::query()->whereNotNull('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');
        $years->push((int) now()->year);
        $years = $years->unique()->sortDesc()->values();
        $periodLocks = TriwulanPeriodLock::with('lockedBy')
            ->whereIn('tahun', $years)
            ->get()
            ->keyBy(fn (TriwulanPeriodLock $lock) => $lock->tahun . '-' . $lock->triwulan);

        return view('triwulan.index', compact('subKegiatans', 'hasSubKegiatans', 'years', 'periodLocks'));
    }

    /** Form input target & realisasi TW I-IV untuk satu subkegiatan. */
    public function edit(SubKegiatan $subKegiatan): View
    {
        $subKegiatan->load(['targetTriwulans', 'realisasiTriwulans', 'kegiatan.program']);
        $lockedQuarters = TriwulanPeriodLock::where('tahun', $subKegiatan->tahun)
            ->pluck('triwulan')
            ->map(fn ($quarter) => (int) $quarter)
            ->all();

        return view('triwulan.edit', compact('subKegiatan', 'lockedQuarters'));
    }

    public function update(Request $request, SubKegiatan $subKegiatan): RedirectResponse
    {
        $validated = $request->validate([
            'target' => 'required|array|size:4',
            'target.*' => 'nullable|numeric|min:0',
            'realisasi' => 'required|array|size:4',
            'realisasi.*' => 'nullable|numeric|min:0',
            'keterangan' => 'nullable|array',
            'keterangan.*' => 'nullable|string|max:255',
            'faktor_penghambat' => 'nullable|array',
            'faktor_penghambat.*' => 'nullable|string|max:10000',
            'faktor_pendorong' => 'nullable|array',
            'faktor_pendorong.*' => 'nullable|string|max:10000',
            'rekomendasi' => 'nullable|array',
            'rekomendasi.*' => 'nullable|string|max:10000',
        ]);

        $skippedQuarters = [];
        DB::transaction(function () use ($validated, $subKegiatan, $request, &$skippedQuarters): void {
            $isAdmin = $request->user()->isAdmin();
            $lockedQuarters = $isAdmin
                ? []
                : TriwulanPeriodLock::where('tahun', $subKegiatan->tahun)
                    ->lockForUpdate()
                    ->pluck('triwulan')
                    ->map(fn ($quarter) => (int) $quarter)
                    ->all();

            abort_if(count($lockedQuarters) === 4, 403, 'Seluruh periode triwulan untuk tahun ini sudah ditutup.');

            for ($tw = 1; $tw <= 4; $tw++) {
                if (in_array($tw, $lockedQuarters, true)) {
                    $skippedQuarters[] = $tw;
                    continue;
                }

                $keys = ['sub_kegiatan_id' => $subKegiatan->id, 'triwulan' => $tw];
                TargetTriwulan::updateOrCreate($keys, [
                    'target' => $validated['target'][$tw] ?? 0,
                ]);

                $realisasi = $validated['realisasi'][$tw] ?? '';
                $keterangan = trim($validated['keterangan'][$tw] ?? '');
                $faktorPenghambat = trim($validated['faktor_penghambat'][$tw] ?? '');
                $faktorPendorong = trim($validated['faktor_pendorong'][$tw] ?? '');
                $rekomendasi = trim($validated['rekomendasi'][$tw] ?? '');
                $realisasiRecord = RealisasiTriwulan::firstOrNew($keys);
                if ($realisasi !== '' && $realisasiRecord->reported_at === null) {
                    $realisasiRecord->reported_at = now();
                }
                $realisasiRecord->fill([
                    'realisasi' => $realisasi === '' ? 0 : $realisasi,
                    'keterangan' => $keterangan === '' ? null : $keterangan,
                    'faktor_penghambat' => $faktorPenghambat === '' ? null : $faktorPenghambat,
                    'faktor_pendorong' => $faktorPendorong === '' ? null : $faktorPendorong,
                    'rekomendasi' => $rekomendasi === '' ? null : $rekomendasi,
                ]);
                $realisasiRecord->save();
            }
        });

        $message = 'Data target & realisasi triwulan berhasil disimpan.';
        if ($skippedQuarters !== []) {
            $labels = collect($skippedQuarters)->map(fn ($quarter) => ['I', 'II', 'III', 'IV'][$quarter - 1])->implode(', ');
            $message .= " Input TW {$labels} tidak diubah karena periodenya ditutup.";
        }

        return redirect()->route('triwulan.index')->with('success', $message);
    }

    public function lock(int $tahun, int $triwulan): RedirectResponse
    {
        $lock = TriwulanPeriodLock::firstOrCreate(
            ['tahun' => $tahun, 'triwulan' => $triwulan],
            ['locked_by' => request()->user()->id],
        );

        return back()->with('success', $lock->wasRecentlyCreated
            ? "Periode TW {$triwulan} tahun {$tahun} berhasil ditutup."
            : "Periode TW {$triwulan} tahun {$tahun} memang sudah ditutup.");
    }

    public function unlock(int $tahun, int $triwulan): RedirectResponse
    {
        $lock = TriwulanPeriodLock::where('tahun', $tahun)->where('triwulan', $triwulan)->first();
        if ($lock === null) {
            return back()->with('success', "Periode TW {$triwulan} tahun {$tahun} memang sudah terbuka.");
        }

        $lock->delete();

        return back()->with('success', "Periode TW {$triwulan} tahun {$tahun} berhasil dibuka kembali.");
    }
}
