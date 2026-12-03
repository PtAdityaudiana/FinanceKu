<x-admin-layout
    title="Akun User"
    heading="Manajemen Akun User"
    subheading="Buat, edit, reset password, atau nonaktifkan akun pengguna FinanceKu"
>
    <x-slot:actions>
        <a
            href="{{ route('admin.users.create') }}"
            class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Tambah User
        </a>
    </x-slot:actions>

    <div x-data="{ deleteTarget: null }">
        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('admin.users.index') }}" class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="search" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Cari Nama / Email</label>
                    <input
                        id="search"
                        name="search"
                        type="text"
                        value="{{ $filters['search'] }}"
                        placeholder="Nama atau email akun..."
                        class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                </div>

                <div>
                    <label for="role" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Role</label>
                    <select
                        id="role"
                        name="role"
                        class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="all" @selected($filters['role'] === 'all')>Semua Role</option>
                        <option value="user" @selected($filters['role'] === 'user')>User Biasa</option>
                        <option value="admin" @selected($filters['role'] === 'admin')>Administrator</option>
                    </select>
                </div>

                <div>
                    <label for="status" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Status Akun</label>
                    <select
                        id="status"
                        name="status"
                        class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="all" @selected($filters['status'] === 'all')>Semua Status</option>
                        <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button
                        type="submit"
                        class="min-h-[44px] flex-1 rounded-xl bg-indigo-600 px-4 text-sm font-semibold text-white transition hover:bg-indigo-700"
                    >
                        Terapkan
                    </button>
                    <a
                        href="{{ route('admin.users.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                    >
                        Reset
                    </a>
                </div>
            </div>
        </form>

        {{-- Users Table --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3.5">Pengguna</th>
                            <th class="px-5 py-3.5">Role</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Transaksi</th>
                            <th class="px-5 py-3.5">Login Terakhir</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($users as $managedUser)
                            @php $isSelf = $managedUser->id === auth()->id(); @endphp
                            <tr class="transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $managedUser->isAdmin() ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300' }}">
                                            {{ strtoupper(mb_substr($managedUser->name, 0, 1)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-slate-900 dark:text-slate-100">
                                                {{ $managedUser->name }}
                                                @if ($isSelf)
                                                    <span class="ml-1 rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">Anda</span>
                                                @endif
                                            </p>
                                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $managedUser->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $managedUser->isAdmin() ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                        {{ $managedUser->isAdmin() ? 'Admin' : 'User' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($isSelf)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('admin.users.toggle', $managedUser) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-[36px] items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold transition {{ $managedUser->is_active ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-950/60 dark:text-rose-300' }}"
                                            >
                                                <span class="h-1.5 w-1.5 rounded-full {{ $managedUser->is_active ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                                {{ $managedUser->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-medium tabular-nums text-slate-700 dark:text-slate-200">{{ number_format($managedUser->transactions_count) }} trx</p>
                                    @if (! $managedUser->isAdmin())
                                        <p class="text-xs text-slate-400">Streak {{ $managedUser->current_streak }} hari</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs tabular-nums text-slate-500 dark:text-slate-400">
                                    {{ $managedUser->last_login_at?->format('d M Y H:i') ?? 'Belum pernah' }}
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a
                                            href="{{ route('admin.users.edit', $managedUser) }}"
                                            class="inline-flex min-h-[38px] items-center rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                        >
                                            Edit
                                        </a>
                                        @unless ($isSelf)
                                            <button
                                                type="button"
                                                @click="deleteTarget = { id: {{ $managedUser->id }}, name: @js($managedUser->name), email: @js($managedUser->email), transactions: {{ $managedUser->transactions_count }}, action: @js(route('admin.users.destroy', $managedUser)) }"
                                                class="inline-flex min-h-[38px] items-center rounded-xl border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-300"
                                            >
                                                Hapus
                                            </button>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                    Tidak ada akun yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        {{-- Delete Confirmation Modal --}}
        <div
            x-show="deleteTarget !== null"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-[2px]"
        >
            <div
                @click.outside="deleteTarget = null"
                class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900"
            >
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Hapus Akun Pengguna?</h3>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                    Akun <span class="font-semibold text-slate-900 dark:text-slate-100" x-text="deleteTarget?.name"></span> (<span x-text="deleteTarget?.email"></span>) beserta seluruh <span class="font-semibold" x-text="deleteTarget?.transactions"></span> transaksi dan budget miliknya akan dihapus permanen.
                </p>
                <div class="mt-5 flex justify-end gap-2.5">
                    <button
                        type="button"
                        @click="deleteTarget = null"
                        class="min-h-[44px] rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        Batal
                    </button>
                    <form method="POST" :action="deleteTarget?.action">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="min-h-[44px] rounded-xl bg-rose-600 px-4 text-sm font-semibold text-white hover:bg-rose-700"
                        >
                            Ya, Hapus Permanen
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
