@php
    $isEdit = isset($category);
    $initialName = old('name', $category->name ?? '');
    $initialType = old('type', $category->type ?? 'expense');
    $initialIcon = old('icon', $category->icon ?? 'tag');
    $initialColor = old('color', $category->color ?? 'bg-orange-100 text-orange-600');
    $initialOrder = old('sort_order', $category->sort_order ?? ($nextOrder ?? 0));
    $initialActive = old('is_active', $category->is_active ?? true);
    $typeLocked = $isEdit && ($category->transactions_count ?? 0) > 0;
@endphp

<div
    x-data="{
        name: @js($initialName),
        type: @js($initialType),
        icon: @js($initialIcon),
        color: @js($initialColor),
        submitting: false,
    }"
    class="grid grid-cols-1 gap-6 lg:grid-cols-3"
>
    {{-- Main Form --}}
    <form
        method="POST"
        action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
        @submit="submitting = true"
        class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:col-span-2"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            {{-- Category Name --}}
            <div>
                <label for="name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                    Nama Kategori
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    required
                    maxlength="80"
                    x-model="name"
                    placeholder="Mis. Kesehatan, Investasi..."
                    class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                >
                @error('name')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Category Type --}}
            <div>
                <label for="type" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                    Tipe Transaksi
                </label>
                @if ($typeLocked)
                    <input type="hidden" name="type" value="{{ $category->type }}">
                    <div class="flex min-h-[44px] items-center justify-between rounded-xl border border-slate-200 bg-slate-100 px-3.5 text-sm font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-400">
                        <span>{{ $category->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</span>
                        <span class="text-[11px] text-amber-600 dark:text-amber-400">Terkunci ({{ $category->transactions_count }} trx)</span>
                    </div>
                @else
                    <select
                        id="type"
                        name="type"
                        x-model="type"
                        class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="expense">Pengeluaran</option>
                        <option value="income">Pemasukan</option>
                    </select>
                @endif
                @error('type')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            {{-- Sort Order --}}
            <div>
                <label for="sort_order" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                    Urutan Tampil
                </label>
                <input
                    id="sort_order"
                    name="sort_order"
                    type="number"
                    min="0"
                    max="9999"
                    value="{{ $initialOrder }}"
                    class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm tabular-nums text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                >
                @error('sort_order')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Active Status --}}
            <div class="flex items-end">
                <label class="flex min-h-[44px] w-full cursor-pointer items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 dark:border-slate-700 dark:bg-slate-800">
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Aktif di Quick Add User</span>
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        @checked((bool) $initialActive)
                        class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                    >
                </label>
            </div>
        </div>

        {{-- Visual Icon Picker --}}
        <div>
            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">Pilih Ikon</p>
            <input type="hidden" name="icon" :value="icon">
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-5">
                @foreach ($availableIcons as $iconKey => $iconLabel)
                    <button
                        type="button"
                        @click="icon = @js($iconKey)"
                        :class="icon === @js($iconKey) ? 'border-indigo-500 bg-indigo-50/80 ring-2 ring-indigo-500/20 dark:border-indigo-400 dark:bg-indigo-950/50' : 'border-slate-200 bg-white hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800/60 dark:hover:bg-slate-800'"
                        class="flex min-h-[68px] flex-col items-center justify-center gap-1.5 rounded-xl border p-2 text-center transition"
                    >
                        <x-category-icon :name="$iconKey" class="h-5 w-5 text-slate-700 dark:text-slate-200" />
                        <span class="line-clamp-1 text-[11px] font-medium text-slate-600 dark:text-slate-300">{{ $iconLabel }}</span>
                    </button>
                @endforeach
            </div>
            @error('icon')
                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        {{-- Color Palette Picker --}}
        <div>
            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">Pilih Warna Chip</p>
            <input type="hidden" name="color" :value="color">
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach ($availableColors as $colorClass => $colorLabel)
                    <button
                        type="button"
                        @click="color = @js($colorClass)"
                        :class="color === @js($colorClass) ? 'border-indigo-500 ring-2 ring-indigo-500/25 dark:border-indigo-400' : 'border-slate-200 dark:border-slate-700'"
                        class="flex min-h-[44px] items-center gap-2.5 rounded-xl border bg-white px-3 py-2 text-left transition hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-800"
                    >
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $colorClass }}">
                            <span class="h-2.5 w-2.5 rounded-full bg-current"></span>
                        </span>
                        <span class="truncate text-xs font-medium text-slate-700 dark:text-slate-200">{{ $colorLabel }}</span>
                    </button>
                @endforeach
            </div>
            @error('color')
                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        {{-- Actions --}}
        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5 dark:border-slate-800">
            <a
                href="{{ route('admin.categories.index') }}"
                class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
            >
                Batal
            </a>
            <button
                type="submit"
                :disabled="submitting"
                class="inline-flex min-h-[44px] items-center rounded-xl bg-indigo-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-60"
            >
                {{ $isEdit ? 'Simpan Perubahan' : 'Tambah Kategori' }}
            </button>
        </div>
    </form>

    {{-- Live Preview Card --}}
    <aside class="space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pratinjau Tampilan User</p>
            <div class="mt-4 flex items-center gap-3.5 rounded-2xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950">
                <span :class="color" class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl">
                    @foreach ($availableIcons as $iconKey => $iconLabel)
                        <template x-if="icon === @js($iconKey)">
                            <x-category-icon :name="$iconKey" class="h-6 w-6" />
                        </template>
                    @endforeach
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-slate-900 dark:text-slate-100" x-text="name || 'Nama Kategori'"></p>
                    <p class="text-xs text-slate-500 dark:text-slate-400" x-text="type === 'income' ? 'Kategori Pemasukan' : 'Kategori Pengeluaran'"></p>
                </div>
            </div>
            <p class="mt-3 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                Kategori aktif langsung tersedia di form Quick Add dan Filter Riwayat milik seluruh pengguna FinanceKu.
            </p>
        </div>
    </aside>
</div>
