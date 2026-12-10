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

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full border dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300">
                            <thead>
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Sub Kegiatan</th>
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
                                            @php $c = $s->capaian($tw); @endphp
                                            <td class="border dark:border-gray-600 px-4 py-2 text-center whitespace-nowrap">
                                                @if ($c === null)
                                                    <span class="text-gray-400 dark:text-gray-500">-</span>
                                                @else
                                                    <span class="font-semibold {{ $c >= 100 ? 'text-green-700 dark:text-green-400' : ($c >= 75 ? 'text-yellow-700 dark:text-yellow-400' : 'text-red-700 dark:text-red-400') }}">
                                                        {{ number_format($c, 2, ',', '.') }}%
                                                    </span>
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
                                                <h3 class="font-semibold text-gray-800 dark:text-gray-100">Belum ada sub kegiatan untuk diisi</h3>
                                                <p class="mt-1">Buat tujuan, program, kegiatan, dan sub kegiatan terlebih dahulu. Setelah itu, target dan realisasi triwulan dapat diinput.</p>
                                                <a href="{{ route('sub-kegiatan.index') }}" class="mt-3 inline-flex min-h-10 items-center rounded-lg border border-blue-300 px-4 py-2 font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:text-blue-300 dark:hover:bg-gray-700">Buka data sub kegiatan</a>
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
