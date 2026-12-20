<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
            Input Target & Realisasi Triwulan
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <form action="{{ route('triwulan.update', $subKegiatan) }}" method="POST" class="p-6">
                    @csrf
                    @method('PUT')

                    <div class="mb-6">
                        <div class="text-sm text-gray-500 dark:text-gray-400">{{ $subKegiatan->kegiatan->program->nama ?? '' }} / {{ $subKegiatan->kegiatan->nama ?? '' }}</div>
                        <div class="text-lg font-semibold text-gray-800 dark:text-gray-100">{{ $subKegiatan->nama }}</div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            Indikator: {{ $subKegiatan->indikator ?? '-' }} |
                            Satuan: {{ $subKegiatan->satuan ?? '-' }} |
                            Target tahunan: {{ number_format((float) $subKegiatan->target_tahunan, 2, ',', '.') }}
                        </div>
                    </div>

                    @if ($errors->any())
                        <div class="mb-4 rounded bg-red-100 dark:bg-red-900/60 px-4 py-3 text-red-800 dark:text-red-200">
                            Periksa kembali isian form.
                        </div>
                    @endif

                    @if (count($lockedQuarters) > 0)
                        <div role="status" class="mb-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                            @if (auth()->user()->isAdmin())
                                Periode berikut ditutup untuk operator. Admin masih dapat mengubah datanya.
                            @else
                                Input periode berikut ditutup. Nilainya hanya dapat dilihat dan tidak akan diubah saat disimpan.
                            @endif
                            <span class="font-semibold">
                                @foreach ($lockedQuarters as $quarter)
                                    TW {{ ['I', 'II', 'III', 'IV'][$quarter - 1] }}@if (!$loop->last), @endif
                                @endforeach
                            </span>
                        </div>
                    @endif

                    <div class="overflow-x-auto">
                        <table class="responsive-input-table min-w-full border dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300">
                            <thead class="sr-only sm:not-sr-only">
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="border dark:border-gray-600 px-4 py-2">Triwulan</th>
                                    <th class="border dark:border-gray-600 px-4 py-2">Target</th>
                                    <th class="border dark:border-gray-600 px-4 py-2">Realisasi</th>
                                    <th class="border dark:border-gray-600 px-4 py-2">Keterangan</th>
                                    <th class="border dark:border-gray-600 px-4 py-2">Faktor Penghambat</th>
                                    <th class="border dark:border-gray-600 px-4 py-2">Faktor Pendorong</th>
                                    <th class="border dark:border-gray-600 px-4 py-2">Rekomendasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($tw = 1; $tw <= 4; $tw++)
                                    @php
                                        $t = $subKegiatan->targetTriwulans->firstWhere('triwulan', $tw);
                                        $r = $subKegiatan->realisasiTriwulans->firstWhere('triwulan', $tw);
                                        $isLockedForOperator = !auth()->user()->isAdmin() && in_array($tw, $lockedQuarters, true);
                                    @endphp
                                    <tr>
                                        <td data-label="Triwulan" class="border dark:border-gray-600 px-4 py-2 text-center font-medium">TW {{ $tw }}</td>
                                        <td data-label="Target" class="border dark:border-gray-600 px-4 py-2">
                                            <input type="number" step="0.01" min="0" name="target[{{ $tw }}]"
                                                   value="{{ old("target.$tw", $t->target ?? '') }}"
                                                   @readonly($isLockedForOperator)
                                                   class="block w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm {{ $isLockedForOperator ? 'cursor-not-allowed opacity-60' : '' }}">
                                        </td>
                                        <td data-label="Realisasi" class="border dark:border-gray-600 px-4 py-2">
                                            <input type="number" step="0.01" min="0" name="realisasi[{{ $tw }}]"
                                                   value="{{ old("realisasi.$tw", $r->realisasi ?? '') }}"
                                                   @readonly($isLockedForOperator)
                                                   class="block w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm {{ $isLockedForOperator ? 'cursor-not-allowed opacity-60' : '' }}">
                                            @if ($r?->reported_at)
                                                <span class="mt-1 block text-xs text-green-700 dark:text-green-400">Dilaporkan {{ $r->reported_at->format('d/m/Y') }}</span>
                                            @endif
                                        </td>
                                        <td data-label="Keterangan" class="border dark:border-gray-600 px-4 py-2">
                                            <input type="text" name="keterangan[{{ $tw }}]"
                                                   value="{{ old("keterangan.$tw", $r->keterangan ?? '') }}"
                                                   @readonly($isLockedForOperator)
                                                   class="block w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm {{ $isLockedForOperator ? 'cursor-not-allowed opacity-60' : '' }}">
                                        </td>
                                        <td data-label="Faktor Penghambat" class="border dark:border-gray-600 px-4 py-2">
                                            <textarea name="faktor_penghambat[{{ $tw }}]" rows="3"
                                                      @readonly($isLockedForOperator)
                                                      class="block w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm {{ $isLockedForOperator ? 'cursor-not-allowed opacity-60' : '' }}">{{ old("faktor_penghambat.$tw", $r->faktor_penghambat ?? '') }}</textarea>
                                        </td>
                                        <td data-label="Faktor Pendorong" class="border dark:border-gray-600 px-4 py-2">
                                            <textarea name="faktor_pendorong[{{ $tw }}]" rows="3"
                                                      @readonly($isLockedForOperator)
                                                      class="block w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm {{ $isLockedForOperator ? 'cursor-not-allowed opacity-60' : '' }}">{{ old("faktor_pendorong.$tw", $r->faktor_pendorong ?? '') }}</textarea>
                                        </td>
                                        <td data-label="Rekomendasi" class="border dark:border-gray-600 px-4 py-2">
                                            <textarea name="rekomendasi[{{ $tw }}]" rows="3"
                                                      @readonly($isLockedForOperator)
                                                      class="block w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm {{ $isLockedForOperator ? 'cursor-not-allowed opacity-60' : '' }}">{{ old("rekomendasi.$tw", $r->rekomendasi ?? '') }}</textarea>
                                        </td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row">
                        <button type="submit"
                                @disabled(!auth()->user()->isAdmin() && count($lockedQuarters) === 4)
                                class="min-h-11 rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">Simpan</button>
                        <a href="{{ route('triwulan.index') }}"
                           class="inline-flex min-h-11 items-center justify-center rounded bg-gray-200 dark:bg-gray-700 px-4 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-gray-600">Kembali</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
