<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\Tujuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $q = trim($validated['q'] ?? '');
        $programs = Program::with('tujuan')
            ->when($q !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('kode', 'like', "%{$q}%")
                ->orWhere('nama', 'like', "%{$q}%")
                ->orWhere('sasaran', 'like', "%{$q}%")
                ->orWhereHas('tujuan', fn ($tujuan) => $tujuan->where('nama', 'like', "%{$q}%"))))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $hasTujuans = Tujuan::exists();

        return view('program.index', compact('programs', 'q', 'hasTujuans'));
    }

    public function create(): View
    {
        $tujuans = Tujuan::orderBy('nama')->get();

        return view('program.create', compact('tujuans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tujuan_id' => 'required|exists:tujuans,id',
            'kode' => 'nullable|string|max:50',
            'nama' => 'required|string|max:255',
            'sasaran' => 'nullable|string',
        ]);

        Program::create($validated);

        return redirect()->route('program.index')
            ->with('success', 'Data program berhasil ditambahkan.');
    }

    public function edit(Program $program): View
    {
        $tujuans = Tujuan::orderBy('nama')->get();

        return view('program.edit', compact('program', 'tujuans'));
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        $validated = $request->validate([
            'tujuan_id' => 'required|exists:tujuans,id',
            'kode' => 'nullable|string|max:50',
            'nama' => 'required|string|max:255',
            'sasaran' => 'nullable|string',
        ]);

        $program->update($validated);

        return redirect()->route('program.index')
            ->with('success', 'Data program berhasil diperbarui.');
    }

    public function destroy(Program $program): RedirectResponse
    {
        $program->delete();

        return redirect()->route('program.index')
            ->with('success', 'Data program berhasil dihapus.');
    }
}
