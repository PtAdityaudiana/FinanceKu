<x-admin-layout
    title="Master Kategori"
    heading="Master Data Kategori"
    subheading="Kelola kategori pemasukan dan pengeluaran global yang muncul pada aplikasi pengguna"
>
    <x-slot:actions>
        <a
            href="{{ route('admin.categories.create') }}"
            class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Tambah Kategori
        </a>
    </x-slot:actions>

    <div x-data="{ deleteTarget: null }">
        {{-- Filter Card --}}
        <form method="GET" action="{{ route('admin.categories.index') }}" class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="search" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Cari Nama Kategori</label>
                    <input
                        id="search"
                        name="search"
                        type="text"
                        value="{{ $filters['search'] }}"
                        placeholder="Contoh: Makan, Gaji..."
                        class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                </div>

                <div>
                    <label for="type" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Tipe</label>
                    <select
                        id="type"
                        name="type"
                        class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="all" @selected($filters['type'] === 'all')>Semua Tipe</option>
                        <option value="expense" @selected($filters['type'] === 'expense')>Pengeluaran</option>
                        <option value="income" @selected($filters['type'] === 'income')>Pemasukan</option>
                    </select>
                </div>

                <div>
                    <label for="status" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Status</label>
                    <select
                        id="status"
                        name="status"
                        class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="all" @selected($filters['status'] === 'all')>Semua Status ({{ $totalActive + $totalInactive }})</option>
                        <option value="active" @selected($filters['status'] === 'active')>Aktif ({{ $totalActive }})</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif ({{ $totalInactive }})</option>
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
                        href="{{ route('admin.categories.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                    >
                        Reset
                    </a>
                </div>
            </div>
        </form>

        {{-- Table Card --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3.5">Kategori</th>
                            <th class="px-5 py-3.5">Tipe</th>
                            <th class="px-5 py-3.5">Urutan</th>
                            <th class="px-5 py-3.5">Transaksi</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($categories as $category)
                            <tr class="transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $category->color }}">
                                            <x-category-icon :name="$category->icon" class="h-5 w-5" />
                                        </span>
                                        <div>
                                            <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $category->name }}</p>
                                            <p class="text-xs text-slate-400">Ikon: {{ $category->icon }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($category->type === 'income')
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                            Pemasukan
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                                            Pengeluaran
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 tabular-nums text-slate-600 dark:text-slate-300">
                                    #{{ $category->sort_order }}
                                </td>
                                <td class="px-5 py-3.5 tabular-nums font-medium text-slate-700 dark:text-slate-200">
                                    {{ number_format($category->transactions_count) }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <form method="POST" action="{{ route('admin.categories.toggle', $category) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="inline-flex min-h-[36px] items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold transition {{ $category->is_active ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400' }}"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full {{ $category->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a
                                            href="{{ route('admin.categories.edit', $category) }}"
                                            class="inline-flex min-h-[38px] items-center rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                        >
                                            Edit
                                        </a>
                                        @if ($category->transactions_count === 0)
                                            <button
                                                type="button"
                                                @click="deleteTarget = { id: {{ $category->id }}, name: @js($category->name), action: @js(route('admin.categories.destroy', $category)) }"
                                                class="inline-flex min-h-[38px] items-center rounded-xl border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-300"
                                            >
                                                Hapus
                                            </button>
                                        @else
                                            <span
                                                title="Tidak dapat dihapus karena masih digunakan di transaksi"
                                                class="inline-flex min-h-[38px] cursor-not-allowed items-center rounded-xl border border-slate-100 bg-slate-50 px-3 text-xs font-medium text-slate-400 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-500"
                                            >
                                                Dipakai
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                    Tidak ada kategori yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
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
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Hapus Kategori?</h3>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                    Kategori <span class="font-semibold text-slate-900 dark:text-slate-100" x-text="deleteTarget?.name"></span> akan dihapus secara permanen dari master data.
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
                            Ya, Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
