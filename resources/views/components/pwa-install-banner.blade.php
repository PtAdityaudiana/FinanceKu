<div
    x-data="{
        deferredPrompt: null,
        visible: false,

        init() {
            const isStandalone = window.matchMedia('(display-mode: standalone)').matches
                || window.navigator.standalone === true;
            const isDismissed = localStorage.getItem('financeku_pwa_dismissed') === '1';

            if (isStandalone || isDismissed) {
                return;
            }

            window.addEventListener('beforeinstallprompt', (event) => {
                event.preventDefault();
                this.deferredPrompt = event;
                this.visible = true;
            });

            window.addEventListener('appinstalled', () => {
                this.visible = false;
                this.deferredPrompt = null;
            });
        },

        async install() {
            if (!this.deferredPrompt) {
                return;
            }
            this.deferredPrompt.prompt();
            await this.deferredPrompt.userChoice;
            this.deferredPrompt = null;
            this.visible = false;
        },

        dismiss() {
            this.visible = false;
            localStorage.setItem('financeku_pwa_dismissed', '1');
        }
    }"
    x-show="visible"
    x-transition
    x-cloak
    class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50/90 px-3.5 py-2.5 shadow-xs dark:border-emerald-500/30 dark:bg-emerald-500/15"
>
    <div class="flex items-center justify-between gap-2.5">
        <div class="flex min-w-0 items-center gap-2.5">
            <img
                src="/icons/icon-192x192.png"
                alt="FinanceKu"
                class="h-9 w-9 shrink-0 rounded-xl shadow-xs"
            >
            <div class="min-w-0">
                <p class="truncate text-xs font-bold text-emerald-950 dark:text-emerald-200">Pasang FinanceKu</p>
                <p class="truncate text-[11px] text-emerald-800/80 dark:text-emerald-300/80">Akses cepat langsung dari layar utama HP</p>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-1">
            <button
                type="button"
                @click="install()"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-emerald-600 px-3.5 text-xs font-semibold text-white transition hover:bg-emerald-700 active:scale-95"
            >
                Pasang
            </button>
            <button
                type="button"
                @click="dismiss()"
                aria-label="Tutup banner pasang aplikasi"
                class="flex h-11 w-11 items-center justify-center rounded-xl text-emerald-700/70 transition hover:bg-emerald-100 hover:text-emerald-900 dark:text-emerald-300/80 dark:hover:bg-emerald-500/20 dark:hover:text-emerald-100"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>
</div>
