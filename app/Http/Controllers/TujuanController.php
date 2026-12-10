<?php

namespace App\Http\Controllers;

use App\Models\Tujuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TujuanController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $q = trim($validated['q'] ?? '');
        $tujuans = Tujuan::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('kode', 'like', "%{$q}%")
                ->orWhere('nama', 'like', "%{$q}%")))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('tujuan.index', compact('tujuans', 'q'));
    }

    public function create(): View
    {
        return view('tujuan.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => 'nullable|string|max:50',
            'nama' => 'required|string|max:255',
        ]);

        Tujuan::create($validated);

        return redirect()->route('tujuan.index')
            ->with('success', 'Data tujuan berhasil ditambahkan.');
    }

    public function edit(Tujuan $tujuan): View
    {
        return view('tujuan.edit', compact('tujuan'));
    }

    public function update(Request $request, Tujuan $tujuan): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => 'nullable|string|max:50',
            'nama' => 'required|string|max:255',
        ]);

        $tujuan->update($validated);

        return redirect()->route('tujuan.index')
            ->with('success', 'Data tujuan berhasil diperbarui.');
    }

    public function destroy(Tujuan $tujuan): RedirectResponse
    {
        $tujuan->delete();

        return redirect()->route('tujuan.index')
            ->with('success', 'Data tujuan berhasil dihapus.');
    }
}
