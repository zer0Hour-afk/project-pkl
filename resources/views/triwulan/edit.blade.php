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

                    <div class="overflow-x-auto">
                        <table class="responsive-input-table min-w-full border dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300">
                            <thead class="sr-only sm:not-sr-only">
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="border dark:border-gray-600 px-4 py-2">Triwulan</th>
                                    <th class="border dark:border-gray-600 px-4 py-2">Target</th>
                                    <th class="border dark:border-gray-600 px-4 py-2">Realisasi</th>
                                    <th class="border dark:border-gray-600 px-4 py-2">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($tw = 1; $tw <= 4; $tw++)
                                    @php
                                        $t = $subKegiatan->targetTriwulans->firstWhere('triwulan', $tw);
                                        $r = $subKegiatan->realisasiTriwulans->firstWhere('triwulan', $tw);
                                    @endphp
                                    <tr>
                                        <td data-label="Triwulan" class="border dark:border-gray-600 px-4 py-2 text-center font-medium">TW {{ $tw }}</td>
                                        <td data-label="Target" class="border dark:border-gray-600 px-4 py-2">
                                            <input type="number" step="0.01" min="0" name="target[{{ $tw }}]"
                                                   value="{{ old("target.$tw", $t->target ?? '') }}"
                                                   class="block w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm">
                                        </td>
                                        <td data-label="Realisasi" class="border dark:border-gray-600 px-4 py-2">
                                            <input type="number" step="0.01" min="0" name="realisasi[{{ $tw }}]"
                                                   value="{{ old("realisasi.$tw", $r->realisasi ?? '') }}"
                                                   class="block w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm">
                                            @if ($r?->reported_at)
                                                <span class="mt-1 block text-xs text-green-700 dark:text-green-400">Dilaporkan {{ $r->reported_at->format('d/m/Y') }}</span>
                                            @endif
                                        </td>
                                        <td data-label="Keterangan" class="border dark:border-gray-600 px-4 py-2">
                                            <input type="text" name="keterangan[{{ $tw }}]"
                                                   value="{{ old("keterangan.$tw", $r->keterangan ?? '') }}"
                                                   class="block w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm">
                                        </td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row">
                        <button type="submit"
                                class="min-h-11 rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Simpan</button>
                        <a href="{{ route('triwulan.index') }}"
                           class="inline-flex min-h-11 items-center justify-center rounded bg-gray-200 dark:bg-gray-700 px-4 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-gray-600">Kembali</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
