<?php

namespace App\Http\Controllers;

use App\Models\Kegiatan;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $q = trim($validated['q'] ?? '');
        $kegiatans = Kegiatan::with('program')
            ->when($q !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('kode', 'like', "%{$q}%")
                ->orWhere('nama', 'like', "%{$q}%")
                ->orWhere('sasaran', 'like', "%{$q}%")
                ->orWhereHas('program', fn ($program) => $program->where('nama', 'like', "%{$q}%"))))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $hasPrograms = Program::exists();

        return view('kegiatan.index', compact('kegiatans', 'q', 'hasPrograms'));
    }

    public function create(): View
    {
        $programs = Program::orderBy('nama')->get();

        return view('kegiatan.create', compact('programs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'program_id' => 'required|exists:programs,id',
            'kode' => 'nullable|string|max:50',
            'nama' => 'required|string|max:255',
            'sasaran' => 'nullable|string',
        ]);

        Kegiatan::create($validated);

        return redirect()->route('kegiatan.index')
            ->with('success', 'Data kegiatan berhasil ditambahkan.');
    }

    public function edit(Kegiatan $kegiatan): View
    {
        $programs = Program::orderBy('nama')->get();

        return view('kegiatan.edit', compact('kegiatan', 'programs'));
    }

    public function update(Request $request, Kegiatan $kegiatan): RedirectResponse
    {
        $validated = $request->validate([
            'program_id' => 'required|exists:programs,id',
            'kode' => 'nullable|string|max:50',
            'nama' => 'required|string|max:255',
            'sasaran' => 'nullable|string',
        ]);

        $kegiatan->update($validated);

        return redirect()->route('kegiatan.index')
            ->with('success', 'Data kegiatan berhasil diperbarui.');
    }

    public function destroy(Kegiatan $kegiatan): RedirectResponse
    {
        $kegiatan->delete();

        return redirect()->route('kegiatan.index')
            ->with('success', 'Data kegiatan berhasil dihapus.');
    }
}
