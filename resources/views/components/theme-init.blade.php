<script>
    (function () {
        var stored = localStorage.getItem('financeku_theme');
        var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        var isDark = stored === 'dark' || (stored !== 'light' && prefersDark);

        document.documentElement.classList.toggle('dark', isDark);

        var themeMeta = document.querySelector('meta[name="theme-color"]');
        if (themeMeta) {
            themeMeta.setAttribute('content', isDark ? '#0f172a' : '#059669');
        }
    })();
</script>
