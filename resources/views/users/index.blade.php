<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-100">Manajemen Pengguna</h2>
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
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Tambah pengguna</h3>
                <form method="POST" action="{{ route('users.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    @csrf
                    <label class="text-sm font-medium">Nama<input name="name" required maxlength="255" class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700" value="{{ old('name') }}"></label>
                    <label class="text-sm font-medium">Email<input type="email" name="email" required class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700" value="{{ old('email') }}"></label>
                    <label class="text-sm font-medium">Peran<select name="role" required class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700"><option value="operator">Operator</option><option value="pimpinan">Pimpinan (baca saja)</option><option value="admin">Admin</option></select></label>
                    <label class="text-sm font-medium">Kata sandi<input type="password" name="password" required minlength="12" autocomplete="new-password" class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700"></label>
                    <label class="text-sm font-medium">Ulangi kata sandi<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password" class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700"></label>
                    <div class="sm:col-span-2 lg:col-span-5"><button class="min-h-11 rounded-lg bg-blue-700 px-5 py-2 font-semibold text-white hover:bg-blue-800">Buat akun</button></div>
                </form>
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">Operator dapat mengelola data. Pimpinan hanya dapat melihat dashboard dan laporan.</p>
            </section>

            <section class="space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Daftar pengguna</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Perbarui informasi akun atau atur ulang kata sandi.</p>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $users->total() }} akun</p>
                </div>
                @foreach ($users as $user)
                    <article class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
                        <form id="user-{{ $user->id }}" method="POST" action="{{ route('users.update', $user) }}">
                            @csrf
                            @method('PUT')
                            <div class="mb-4 flex flex-wrap items-center gap-2">
                                <h4 class="font-semibold text-gray-900 dark:text-white">{{ $user->name }}</h4>
                                <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium capitalize text-blue-700 dark:bg-blue-900/40 dark:text-blue-200">{{ $user->role }}</span>
                                @if ($user->is(auth()->user()))
                                    <span class="text-xs text-gray-500 dark:text-gray-400">Akun Anda</span>
                                @endif
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                                    Nama
                                    <input aria-label="Nama {{ $user->name }}" name="name" required maxlength="255" value="{{ $user->name }}" class="mt-1 block min-h-11 w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                </label>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                                    Email
                                    <input aria-label="Email {{ $user->name }}" type="email" name="email" required value="{{ $user->email }}" class="mt-1 block min-h-11 w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                </label>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                                    Peran
                                    <select aria-label="Peran {{ $user->name }}" name="role" required class="mt-1 block min-h-11 w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        @foreach (['operator' => 'Operator', 'pimpinan' => 'Pimpinan (baca saja)', 'admin' => 'Admin'] as $role => $label)
                                            <option value="{{ $role }}" @selected($user->role === $role)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                                    Kata sandi baru
                                    <input aria-label="Kata sandi baru {{ $user->name }}" type="password" name="password" minlength="12" autocomplete="new-password" placeholder="Kosongkan jika tidak diubah" class="mt-1 block min-h-11 w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                </label>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                                    Ulangi kata sandi baru
                                    <input aria-label="Ulangi kata sandi baru {{ $user->name }}" type="password" name="password_confirmation" minlength="12" autocomplete="new-password" placeholder="Masukkan ulang kata sandi" class="mt-1 block min-h-11 w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                </label>
                            </div>
                        </form>
                        <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-gray-100 pt-4 dark:border-gray-700">
                            <button type="submit" form="user-{{ $user->id }}" class="min-h-11 rounded-lg bg-slate-800 px-4 py-2 font-semibold text-white transition hover:bg-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 dark:bg-blue-600 dark:hover:bg-blue-500">Simpan perubahan</button>
                            @if (!$user->is(auth()->user()))
                                <x-delete-confirmation :action="route('users.destroy', $user)" :name="$user->name" />
                            @endif
                        </div>
                    </article>
                @endforeach
                <div class="p-4">{{ $users->links() }}</div>
            </section>
        </div>
    </div>
</x-app-layout>
