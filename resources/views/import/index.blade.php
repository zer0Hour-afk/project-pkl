<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-100">Impor dan Backup Data</h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            @if (session('success'))
                <div role="status" class="rounded-lg bg-green-100 px-4 py-3 text-green-800 dark:bg-green-900/60 dark:text-green-200">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded-lg bg-red-100 px-4 py-3 text-red-800 dark:bg-red-900/60 dark:text-red-200">
                    <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <section class="rounded-2xl bg-white p-6 shadow-sm dark:bg-gray-800">
                <h3 class="text-lg font-semibold">Impor CSV</h3>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">Pilih satu jenis data per file. Impor dilakukan berurutan: tujuan, program, kegiatan, subkegiatan, lalu target dan realisasi triwulan. Setiap tahap menampilkan pratinjau dan kesalahan sebelum penyimpanan.</p>
                <form method="POST" action="{{ route('import.preview') }}" enctype="multipart/form-data" class="mt-5 grid gap-4 sm:grid-cols-[1fr_1.5fr_auto] sm:items-end">
                    @csrf
                    <label class="text-sm font-medium">Jenis data
                        <select name="type" required class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                            @foreach ($schemas as $type => $schema)
                                <option value="{{ $type }}" @selected(old('type') === $type)>{{ $schema['label'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm font-medium">File CSV (maksimum 10 MB)
                        <input type="file" name="file" required accept=".csv,.txt,text/csv" class="mt-1 block w-full rounded-lg border border-gray-300 p-2 text-sm dark:border-gray-600">
                    </label>
                    <button class="min-h-11 rounded-lg bg-blue-700 px-5 py-2 font-semibold text-white hover:bg-blue-800">Pratinjau</button>
                </form>
            </section>

            <section class="rounded-2xl bg-white p-6 shadow-sm dark:bg-gray-800">
                <h3 class="text-lg font-semibold">Template kolom CSV</h3>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($schemas as $type => $schema)
                        <a href="{{ route('import.template', $type) }}" class="rounded-xl border border-gray-200 p-4 transition hover:border-blue-400 hover:bg-blue-50 dark:border-gray-700 dark:hover:bg-gray-700">
                            <span class="block font-semibold">{{ $schema['label'] }}</span>
                            <span class="mt-1 block break-words text-xs text-gray-500 dark:text-gray-400">{{ implode('; ', $schema['headers']) }}</span>
                            <span class="mt-3 block text-sm font-medium text-blue-700 dark:text-blue-300">Unduh template</span>
                        </a>
                    @endforeach
                </div>
            </section>

            @if ($preview)
                <section class="overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-gray-800">
                    <div class="flex flex-col gap-3 border-b border-gray-200 p-6 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-lg font-semibold">Pratinjau: {{ $schemas[$preview['type']]['label'] }}</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ count($preview['rows']) }} baris · Periksa kesalahan sebelum menerapkan.</p>
                        </div>
                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('import.discard') }}">@csrf @method('DELETE')<button class="min-h-10 rounded-lg border border-gray-300 px-4 dark:border-gray-600">Batalkan</button></form>
                            <form method="POST" action="{{ route('import.apply') }}">@csrf<button @disabled($preview['errors'] !== []) class="min-h-10 rounded-lg bg-emerald-700 px-4 font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">Terapkan impor</button></form>
                        </div>
                    </div>

                    @if ($preview['errors'] !== [])
                        <div class="mx-6 mt-5 rounded-lg bg-red-50 p-4 text-sm text-red-800 dark:bg-red-950/50 dark:text-red-200">
                            <h4 class="font-semibold">Perbaiki {{ count($preview['errors']) }} masalah sebelum melanjutkan:</h4>
                            <ul class="mt-2 max-h-48 list-inside list-disc overflow-y-auto">@foreach ($preview['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <div class="max-h-[28rem] overflow-auto p-6">
                        <table class="min-w-full text-left text-sm">
                            <thead class="sticky top-0 bg-gray-100 dark:bg-gray-700"><tr>@foreach ($schemas[$preview['type']]['headers'] as $header)<th class="whitespace-nowrap px-3 py-2">{{ $header }}</th>@endforeach</tr></thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach (array_slice($preview['rows'], 0, 100) as $row)
                                    <tr>@foreach ($schemas[$preview['type']]['headers'] as $header)<td class="max-w-xs px-3 py-2">{{ $row[$header] ?? '' }}</td>@endforeach</tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if (count($preview['rows']) > 100)
                            <p class="mt-3 text-xs text-gray-500">Menampilkan 100 baris pertama dari {{ count($preview['rows']) }}. Seluruh baris yang valid akan diproses.</p>
                        @endif
                    </div>
                </section>
            @endif

            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6 dark:border-amber-900 dark:bg-amber-950/30">
                <h3 class="text-lg font-semibold">Backup database manual</h3>
                <p class="mt-2 text-sm leading-6 text-gray-700 dark:text-gray-300">Unduh salinan struktur dan isi database MySQL ke komputer Anda. File backup berisi seluruh data aplikasi; simpan dengan aman, batasi aksesnya, dan salin ke media terpisah. Pemulihan dilakukan melalui alat MySQL (misalnya phpMyAdmin atau perintah mysql) setelah membuat backup baru.</p>
                <form method="POST" action="{{ route('backup.download') }}" class="mt-4">
                    @csrf
                    <button class="min-h-11 rounded-lg bg-amber-700 px-5 py-2 font-semibold text-white hover:bg-amber-800">Unduh backup SQL</button>
                </form>
                <p class="mt-3 text-xs text-gray-600 dark:text-gray-400">Backup otomatis dan pemulihan satu-klik tidak diaktifkan. Uji pemulihan di database terpisah sebelum menggunakan backup untuk pemulihan produksi.</p>
            </section>

            <section class="rounded-2xl bg-white p-6 shadow-sm dark:bg-gray-800">
                <h3 class="text-lg font-semibold">Pemantauan backup terjadwal</h3>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">Backup otomatis dijalankan sesuai jadwal server. Status berikut menunjukkan hasil terakhir dan kegagalan yang perlu ditindaklanjuti.</p>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-gray-100 dark:bg-gray-700">
                            <tr>
                                <th class="px-3 py-2">Waktu mulai</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="px-3 py-2">File</th>
                                <th class="px-3 py-2">Ukuran</th>
                                <th class="px-3 py-2">Kesalahan</th>
                                <th class="px-3 py-2">Kesalahan notifikasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($backupRuns as $run)
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-3">{{ $run->started_at->locale('id')->translatedFormat('d F Y H:i') }}</td>
                                    <td class="px-3 py-3">
                                        <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $run->status === 'success' ? 'bg-green-100 text-green-800 dark:bg-green-900/60 dark:text-green-200' : ($run->status === 'failed' ? 'bg-red-100 text-red-800 dark:bg-red-900/60 dark:text-red-200' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200') }}">
                                            {{ $run->status === 'success' ? 'Berhasil' : ($run->status === 'failed' ? 'Gagal' : 'Berjalan') }}
                                        </span>
                                    </td>
                                    <td class="max-w-xs break-all px-3 py-3">{{ $run->file_name ?? '-' }}</td>
                                    <td class="whitespace-nowrap px-3 py-3">{{ $run->size_bytes === null ? '-' : number_format($run->size_bytes / 1024, 1, ',', '.') . ' KB' }}</td>
                                    <td class="max-w-md break-words px-3 py-3 text-red-700 dark:text-red-300">{{ $run->error ?? '-' }}</td>
                                    <td class="max-w-md break-words px-3 py-3 text-red-700 dark:text-red-300">{{ $run->notification_error ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">Belum ada hasil backup terjadwal.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
