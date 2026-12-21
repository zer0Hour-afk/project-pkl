<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
            Input Target & Realisasi Triwulan
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 rounded bg-green-100 dark:bg-green-900/60 px-4 py-3 text-green-800 dark:text-green-200">
                    {{ session('success') }}
                </div>
            @endif

            @if ($periodLocks->isNotEmpty())
                <div role="status" class="mb-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                    <strong>Periode input ditutup:</strong>
                    @foreach ($periodLocks as $lock)
                        <span class="inline-block">{{ $lock->tahun }} TW {{ ['I', 'II', 'III', 'IV'][$lock->triwulan - 1] }}@if (!$loop->last),@endif</span>
                    @endforeach
                </div>
            @endif

            @if (auth()->user()->isAdmin())
                <section class="mb-4 rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
                    <h3 class="font-semibold text-gray-800 dark:text-gray-100">Penguncian Periode Triwulan</h3>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Operator tidak dapat mengubah target dan realisasi pada periode yang ditutup. Admin tetap dapat melakukan koreksi.</p>
                    <div class="mt-4 space-y-4">
                        @foreach ($years as $year)
                            <div>
                                <h4 class="mb-2 text-sm font-semibold text-gray-700 dark:text-gray-200">Tahun {{ $year }}</h4>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
                                    @for ($tw = 1; $tw <= 4; $tw++)
                                        @php $lock = $periodLocks->get($year . '-' . $tw); @endphp
                                        <div class="flex items-center justify-between gap-2 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                            <span class="text-sm font-medium">TW {{ ['I', 'II', 'III', 'IV'][$tw - 1] }}</span>
                                            @if ($lock)
                                                <form method="POST" action="{{ route('triwulan.unlock', ['tahun' => $year, 'triwulan' => $tw]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="min-h-9 rounded bg-emerald-700 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-800">Buka periode</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('triwulan.lock', ['tahun' => $year, 'triwulan' => $tw]) }}">
                                                    @csrf
                                                    <button class="min-h-9 rounded bg-amber-700 px-3 py-1 text-xs font-semibold text-white hover:bg-amber-800">Tutup periode</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endfor
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="mb-4 flex flex-wrap gap-3 text-xs text-gray-600 dark:text-gray-300" aria-label="Legenda status capaian">
                        <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-green-600"></span>100% atau lebih</span>
                        <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-yellow-500"></span>75% sampai kurang dari 100%</span>
                        <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-red-600"></span>Di bawah 75%</span>
                        <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-gray-400"></span>Belum ada data</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full border dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300">
                            <thead>
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Subkegiatan</th>
                                    @for ($tw = 1; $tw <= 4; $tw++)
                                        <th class="border dark:border-gray-600 px-4 py-2 text-center">TW {{ $tw }}</th>
                                    @endfor
                                    <th class="border dark:border-gray-600 px-4 py-2 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($subKegiatans as $s)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                        <td class="border dark:border-gray-600 px-4 py-2">
                                            <div class="font-medium text-gray-800 dark:text-gray-100">{{ $s->nama }}</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $s->kegiatan->program->nama ?? '' }}</div>
                                        </td>
                                        @for ($tw = 1; $tw <= 4; $tw++)
                                            @php
                                                $c = $s->capaian($tw);
                                                $target = $s->targetTriwulan($tw);
                                                $periodLock = $periodLocks->get($s->tahun . '-' . $tw);
                                            @endphp
                                            <td class="border dark:border-gray-600 px-4 py-2 text-center whitespace-nowrap">
                                                @if ($target === null)
                                                    <span class="text-gray-500 dark:text-gray-400">Tidak ada target</span>
                                                @elseif ($c === null)
                                                    <span class="text-gray-500 dark:text-gray-400">Belum ada data</span>
                                                @else
                                                    <span class="font-semibold {{ $c >= 100 ? 'text-green-700 dark:text-green-400' : ($c >= 75 ? 'text-yellow-700 dark:text-yellow-400' : 'text-red-700 dark:text-red-400') }}">
                                                        {{ number_format($c, 2, ',', '.') }}%
                                                    </span>
                                                @endif
                                                @if ($periodLock)
                                                    <span class="mt-1 block text-xs font-semibold text-amber-700 dark:text-amber-300">Periode ditutup</span>
                                                @endif
                                            </td>
                                        @endfor
                                        <td class="border dark:border-gray-600 px-4 py-2 text-center whitespace-nowrap">
                                            @if (auth()->user()->canManageData())
                                                <a href="{{ route('triwulan.edit', $s) }}" class="rounded bg-blue-600 px-3 py-1 text-white hover:bg-blue-700">Input</a>
                                            @else
                                                <span class="text-gray-400">Lihat saja</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="border dark:border-gray-600 px-4 py-6 text-center text-gray-500 dark:text-gray-400">
                                            <div class="mx-auto max-w-lg">
                                                <h3 class="font-semibold text-gray-800 dark:text-gray-100">Belum ada subkegiatan untuk diisi</h3>
                                                <p class="mt-1">Buat tujuan, program, kegiatan, dan subkegiatan terlebih dahulu. Setelah itu, target dan realisasi triwulan dapat diinput.</p>
                                                <a href="{{ route('sub-kegiatan.index') }}" class="mt-3 inline-flex min-h-10 items-center rounded-lg border border-blue-300 px-4 py-2 font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:text-blue-300 dark:hover:bg-gray-700">Buka data subkegiatan</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $subKegiatans->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
