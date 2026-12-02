<script>
    (function () {
        const storageKey = 'cq-theme';
        const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        const savedTheme = localStorage.getItem(storageKey);

        function applyTheme(theme) {
            const isDark = theme === 'dark';

            document.documentElement.classList.toggle('dark', isDark);
            document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';

            document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
                button.setAttribute('aria-pressed', String(isDark));
                button.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
            });
        }

        applyTheme(savedTheme === 'dark' || savedTheme === 'light'
            ? savedTheme
            : (mediaQuery.matches ? 'dark' : 'light'));

        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-theme-toggle]');

            if (!button) {
                return;
            }

            const theme = document.documentElement.classList.contains('dark') ? 'light' : 'dark';

            localStorage.setItem(storageKey, theme);
            applyTheme(theme);
        });

        mediaQuery.addEventListener('change', (event) => {
            if (!localStorage.getItem(storageKey)) {
                applyTheme(event.matches ? 'dark' : 'light');
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            applyTheme(document.documentElement.classList.contains('dark') ? 'dark' : 'light');
        });
    })();
</script>
