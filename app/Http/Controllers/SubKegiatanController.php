<?php

namespace App\Http\Controllers;

use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubKegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $q = trim($validated['q'] ?? '');
        $subKegiatans = SubKegiatan::with('kegiatan')
            ->when($q !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('kode', 'like', "%{$q}%")
                ->orWhere('nama', 'like', "%{$q}%")
                ->orWhere('sasaran', 'like', "%{$q}%")
                ->orWhere('indikator', 'like', "%{$q}%")
                ->orWhereHas('kegiatan', fn ($kegiatan) => $kegiatan->where('nama', 'like', "%{$q}%"))))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $hasKegiatans = Kegiatan::exists();

        return view('sub-kegiatan.index', compact('subKegiatans', 'q', 'hasKegiatans'));
    }

    public function create(): View
    {
        $kegiatans = Kegiatan::orderBy('nama')->get();

        return view('sub-kegiatan.create', compact('kegiatans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kegiatan_id' => 'required|exists:kegiatans,id',
            'kode' => 'nullable|string|max:50',
            'nama' => 'required|string|max:255',
            'sasaran' => 'nullable|string',
            'indikator' => 'nullable|string|max:255',
            'satuan' => 'nullable|string|max:50',
            'target_tahunan' => 'nullable|numeric|min:0',
            'tahun' => 'nullable|digits:4|integer|min:2000|max:2100',
            'penanggung_jawab' => 'nullable|string|max:255',
            'link_bukti_dukung' => 'nullable|url:http,https|max:2048',
        ]);

        SubKegiatan::create($validated);

        return redirect()->route('sub-kegiatan.index')
            ->with('success', 'Data sub kegiatan berhasil ditambahkan.');
    }

    public function edit(SubKegiatan $subKegiatan): View
    {
        $kegiatans = Kegiatan::orderBy('nama')->get();

        return view('sub-kegiatan.edit', compact('subKegiatan', 'kegiatans'));
    }

    public function update(Request $request, SubKegiatan $subKegiatan): RedirectResponse
    {
        $validated = $request->validate([
            'kegiatan_id' => 'required|exists:kegiatans,id',
            'kode' => 'nullable|string|max:50',
            'nama' => 'required|string|max:255',
            'sasaran' => 'nullable|string',
            'indikator' => 'nullable|string|max:255',
            'satuan' => 'nullable|string|max:50',
            'target_tahunan' => 'nullable|numeric|min:0',
            'tahun' => 'nullable|digits:4|integer|min:2000|max:2100',
            'penanggung_jawab' => 'nullable|string|max:255',
            'link_bukti_dukung' => 'nullable|url:http,https|max:2048',
        ]);

        $subKegiatan->update($validated);

        return redirect()->route('sub-kegiatan.index')
            ->with('success', 'Data sub kegiatan berhasil diperbarui.');
    }

    public function destroy(SubKegiatan $subKegiatan): RedirectResponse
    {
        $subKegiatan->delete();

        return redirect()->route('sub-kegiatan.index')
            ->with('success', 'Data sub kegiatan berhasil dihapus.');
    }
}
