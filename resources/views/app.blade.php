<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <script>
            // Before the first paint, so a dark page never starts with a white flash. See lib/theme.ts.
            (function () {
                var theme = null;
                try { theme = localStorage.getItem('woordbank.theme'); } catch (e) {}
                if (theme !== 'dark' && theme !== 'light') {
                    theme = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }
                document.documentElement.dataset.theme = theme;
            })();
        </script>
        @vite('resources/js/app.ts')
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>
