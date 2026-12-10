<?php

namespace App\Http\Controllers;

use App\Models\RealisasiTriwulan;
use App\Models\SubKegiatan;
use App\Models\TargetTriwulan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TriwulanController extends Controller
{
    /** Daftar sub kegiatan beserta target/realisasi/capaian per triwulan. */
    public function index(): View
    {
        $subKegiatans = SubKegiatan::with([
            'kegiatan.program', 'targetTriwulans', 'realisasiTriwulans',
        ])->orderBy('kode')->paginate(10);
        $hasSubKegiatans = SubKegiatan::exists();

        return view('triwulan.index', compact('subKegiatans', 'hasSubKegiatans'));
    }

    /** Form input target & realisasi TW I-IV untuk satu sub kegiatan. */
    public function edit(SubKegiatan $subKegiatan): View
    {
        $subKegiatan->load(['targetTriwulans', 'realisasiTriwulans', 'kegiatan.program']);

        return view('triwulan.edit', compact('subKegiatan'));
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
        ]);

        DB::transaction(function () use ($validated, $subKegiatan): void {
            for ($tw = 1; $tw <= 4; $tw++) {
                $keys = ['sub_kegiatan_id' => $subKegiatan->id, 'triwulan' => $tw];
                TargetTriwulan::updateOrCreate($keys, [
                    'target' => $validated['target'][$tw] ?? 0,
                ]);

                $realisasi = $validated['realisasi'][$tw] ?? '';
                $keterangan = trim($validated['keterangan'][$tw] ?? '');
                RealisasiTriwulan::updateOrCreate($keys, [
                    'realisasi' => $realisasi === '' ? 0 : $realisasi,
                    'keterangan' => $keterangan === '' ? null : $keterangan,
                    'reported_at' => $realisasi !== '' || $keterangan !== '' ? now() : null,
                ]);
            }
        });

        return redirect()->route('triwulan.index')
            ->with('success', 'Data target & realisasi triwulan berhasil disimpan.');
    }
}
