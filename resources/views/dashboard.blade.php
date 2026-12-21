<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">Dashboard SIREMON</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Ringkasan rekapitulasi dan monitoring kinerja</p>
            </div>
            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Tahun
                    <select name="tahun" class="mt-1 block w-full rounded-lg border-gray-300 py-2 pe-9 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected($tahun === $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Triwulan
                    <select name="triwulan" class="mt-1 block w-full rounded-lg border-gray-300 py-2 pe-9 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        <option value="all" @selected($triwulan === 'all')>Semua triwulan</option>
                        @foreach ($labelTriwulan as $number => $roman)
                            <option value="{{ $number + 1 }}" @selected((string) ($number + 1) === $triwulan)>Triwulan {{ $roman }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="min-h-11 rounded-lg bg-[#12345a] px-5 py-2 text-sm font-semibold text-white transition hover:bg-[#174b78]">Terapkan</button>
            </form>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (count($reportReminders) > 0)
                <section class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100" aria-labelledby="report-reminders-title">
                    <h3 id="report-reminders-title" class="font-semibold">Pengingat pelaporan</h3>
                    <ul class="mt-2 space-y-1 text-sm">
                        @foreach ($reportReminders as $reminder)
                            <li>TW {{ $labelTriwulan[$reminder['triwulan'] - 1] }} melewati batas {{ $reminder['dueDate']->locale('id')->translatedFormat('d F Y') }}: {{ $reminder['count'] }} subkegiatan belum menandai realisasi sebagai dilaporkan.</li>
                        @endforeach
                    </ul>
                    <a href="{{ route('triwulan.index') }}" class="mt-3 inline-flex font-semibold underline">Periksa data triwulan</a>
                </section>
            @endif

            @if ($jmlSub === 0)
                <section class="rounded-xl border border-blue-200 bg-blue-50 p-5 text-blue-950 dark:border-blue-900 dark:bg-blue-950/30 dark:text-blue-100" aria-labelledby="getting-started-title">
                    <h3 id="getting-started-title" class="font-semibold">Belum ada subkegiatan untuk tahun {{ $tahun }}</h3>
                    <p class="mt-1 text-sm">Mulai dari data induk, lalu lanjutkan secara berurutan: tujuan, program, kegiatan, dan subkegiatan. Jika data tahun ini sudah ada, pilih tahun yang sesuai di atas.</p>
                    <nav aria-label="Urutan pengisian data" class="mt-4 flex flex-wrap gap-2">
                        @foreach ([
                            ['label' => '1. Tujuan', 'route' => 'tujuan.index'],
                            ['label' => '2. Program', 'route' => 'program.index'],
                            ['label' => '3. Kegiatan', 'route' => 'kegiatan.index'],
                            ['label' => '4. Subkegiatan', 'route' => 'sub-kegiatan.index'],
                        ] as $step)
                            <a href="{{ route($step['route']) }}" class="inline-flex min-h-10 items-center rounded-lg border border-blue-300 bg-white px-3 py-2 text-sm font-medium text-blue-800 hover:bg-blue-100 dark:border-blue-800 dark:bg-gray-800 dark:text-blue-200 dark:hover:bg-gray-700">{{ $step['label'] }}</a>
                        @endforeach
                    </nav>
                </section>
            @endif

            @php
                $qualityWarningCount = $qualityWarnings['targetMismatch']['count']
                    + $qualityWarnings['incompleteSubActivities']['count']
                    + array_sum(array_column($qualityWarnings['duplicateCodes'], 'count'));
            @endphp
            @if ($qualityWarningCount > 0)
                <details class="rounded-xl border border-blue-200 bg-blue-50 p-5 text-blue-950 dark:border-blue-900 dark:bg-blue-950/30 dark:text-blue-100">
                    <summary class="cursor-pointer font-semibold">Pemeriksaan data: {{ $qualityWarningCount }} temuan perlu ditinjau</summary>
                    <div class="mt-4 space-y-5 text-sm">
                        @if ($qualityWarnings['duplicateCodes'] !== [])
                            <section>
                                <h4 class="font-semibold">Kode yang digunakan lebih dari sekali</h4>
                                <p class="mt-1 text-blue-900/80 dark:text-blue-200/80">Periksa apakah kode berulang memang disengaja. Subkegiatan dibandingkan dalam tahun {{ $tahun }}.</p>
                                @foreach ($qualityWarnings['duplicateCodes'] as $group)
                                    <div class="mt-2">
                                        <a href="{{ route($group['route']) }}" class="font-medium underline">{{ $group['label'] }} · {{ $group['count'] }} kode berulang</a>
                                        <ul class="mt-1 space-y-1">
                                            @foreach ($group['items'] as $item)
                                                <li>Kode {{ $item->kode }} digunakan {{ $item->total }} kali.</li>
                                            @endforeach
                                            @if ($group['hasMore'])
                                                <li>Daftar dibatasi pada 20 kode pertama.</li>
                                            @endif
                                        </ul>
                                    </div>
                                @endforeach
                            </section>
                        @endif

                        @if ($qualityWarnings['targetMismatch']['count'] > 0)
                            <section>
                                <h4 class="font-semibold">Target tahunan perlu ditinjau dengan target triwulan ({{ $qualityWarnings['targetMismatch']['count'] }})</h4>
                                <ul class="mt-1 space-y-1">
                                    @foreach ($qualityWarnings['targetMismatch']['items'] as $warning)
                                        <li class="flex flex-wrap justify-between gap-x-4">
                                            <a href="{{ route('sub-kegiatan.index') }}" class="underline">{{ $warning['nama'] }}</a>
                                            <span>Target tahunan {{ number_format($warning['tahunan'], 2, ',', '.') }} · Target TW IV {{ $warning['triwulanIv'] === null ? '—' : number_format($warning['triwulanIv'], 2, ',', '.') }} · Jumlah target TW {{ number_format($warning['triwulan'], 2, ',', '.') }}</span>
                                        </li>
                                    @endforeach
                                    @if ($qualityWarnings['targetMismatch']['hasMore'])
                                        <li>Daftar dibatasi pada 20 temuan pertama.</li>
                                    @endif
                                </ul>
                            </section>
                        @endif

                        @if ($qualityWarnings['incompleteSubActivities']['count'] > 0)
                            <section>
                                <h4 class="font-semibold">Informasi subkegiatan belum lengkap ({{ $qualityWarnings['incompleteSubActivities']['count'] }})</h4>
                                <ul class="mt-1 space-y-1">
                                    @foreach ($qualityWarnings['incompleteSubActivities']['items'] as $warning)
                                        <li><a href="{{ route('sub-kegiatan.index') }}" class="underline">{{ $warning['nama'] }}</a> — belum diisi: {{ implode(', ', $warning['missing']) }}.</li>
                                    @endforeach
                                    @if ($qualityWarnings['incompleteSubActivities']['hasMore'])
                                        <li>Daftar dibatasi pada 20 temuan pertama.</li>
                                    @endif
                                </ul>
                            </section>
                        @endif
                    </div>
                </details>
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="text-sm text-gray-500 dark:text-gray-400">Program · {{ $tahun }}</div>
                    <div class="text-3xl font-bold text-gray-800 dark:text-gray-100">{{ $jmlProgram }}</div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="text-sm text-gray-500 dark:text-gray-400">Kegiatan · {{ $tahun }}</div>
                    <div class="text-3xl font-bold text-gray-800 dark:text-gray-100">{{ $jmlKegiatan }}</div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="text-sm text-gray-500 dark:text-gray-400">Subkegiatan · {{ $tahun }}</div>
                    <div class="text-3xl font-bold text-gray-800 dark:text-gray-100">{{ $jmlSub }}</div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="font-semibold mb-1 text-gray-800 dark:text-gray-100">Rata-rata Capaian · {{ $tahun }}</h3>
                    <p class="mb-5 text-sm text-gray-500 dark:text-gray-400">{{ $triwulan === 'all' ? 'Perbandingan capaian semua triwulan' : 'Triwulan ' . $labelTriwulan[(int) $triwulan - 1] }}</p>
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4" role="img" aria-label="Grafik rata-rata capaian per triwulan">
                        @foreach ($triwulans as $tw)
                            @php
                                $capaian = $rataTw[$tw];
                                $tinggi = $capaian === null ? 0 : max(4, min(($capaian / 120) * 100, 100));
                                $status = $targetTersediaTw[$tw] === 0
                                    ? 'Tidak ada target'
                                    : ($capaian === null ? 'Belum ada data' : number_format($capaian, 2, ',', '.') . '%');
                            @endphp
                            <div class="flex min-w-0 flex-col items-center">
                                <div class="flex h-40 w-full items-end justify-center rounded-xl bg-slate-50 px-3 pt-3 dark:bg-gray-700/60">
                                    @if ($capaian !== null)
                                        <div class="w-full max-w-14 rounded-t-lg bg-gradient-to-t from-blue-700 to-teal-500 transition-[height] duration-500 ease-out" style="height: {{ $tinggi }}%" title="{{ number_format($capaian, 2, ',', '.') }}%"></div>
                                    @else
                                        <span class="mb-3 text-xs text-slate-400">{{ $status }}</span>
                                    @endif
                                </div>
                                <span class="mt-2 text-sm font-semibold text-gray-700 dark:text-gray-200">TW {{ $labelTriwulan[$tw - 1] }}</span>
                                <span class="text-sm text-gray-500 dark:text-gray-400">{{ $status }}</span>
                                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $jmlSub === 0 ? 'Belum ada subkegiatan' : ($targetTersediaTw[$tw] === 0 ? 'Tidak ada target untuk triwulan ini' : $dilaporkanTw[$tw] . ' dari ' . $targetTersediaTw[$tw] . ' target dilaporkan') }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="font-semibold mb-4 text-gray-800 dark:text-gray-100">Ringkasan Capaian</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full border dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300">
                            <thead>
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="border dark:border-gray-600 px-4 py-2">Triwulan</th>
                                    <th class="border dark:border-gray-600 px-4 py-2">Rata-rata Capaian</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($triwulans as $tw)
                                    <tr>
                                        <td class="border dark:border-gray-600 px-4 py-2 text-center">TW {{ $labelTriwulan[$tw - 1] }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2 text-center font-semibold">
                                            {{ $targetTersediaTw[$tw] === 0 ? 'Tidak ada target' : ($rataTw[$tw] === null ? 'Belum ada data' : number_format($rataTw[$tw], 2, ',', '.') . '%') }}
                                            <span class="block text-xs font-normal text-gray-500 dark:text-gray-400">{{ $jmlSub === 0 ? 'Belum ada subkegiatan' : ($targetTersediaTw[$tw] === 0 ? 'Tidak ada target untuk triwulan ini' : $dilaporkanTw[$tw] . ' dari ' . $targetTersediaTw[$tw] . ' target dilaporkan') }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</x-app-layout>
