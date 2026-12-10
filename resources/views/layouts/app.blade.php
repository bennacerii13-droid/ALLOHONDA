<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('transport.brand.name'))</title>
    <meta name="description" content="@yield('description', __('Thoughtful, reliable delivery for your home and business.'))">
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=Cairo:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        (() => {
            const supportedLanguages = ['en', 'fr', 'ar'];
            const serverLanguage = @js(app()->getLocale());

            try {
                const savedLanguage = localStorage.getItem('allo-honda-language')
                    || localStorage.getItem('atlas-language');

                if (supportedLanguages.includes(savedLanguage) && savedLanguage !== serverLanguage) {
                    document.cookie = `allo_honda_locale=${savedLanguage}; Path=/; Max-Age=31536000; SameSite=Lax`;
                    window.location.replace(window.location.href);
                }

                if (sessionStorage.getItem('allo-honda-intro-seen') === '1') {
                    document.documentElement.classList.add('allo-intro-seen');
                }
            } catch {
                // The server-rendered locale remains available if browser storage is disabled.
            }
        })();
    </script>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @stack('head')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
</head>
<body>
    @yield('content')

    <script>
        document.querySelectorAll('[data-language-switch]').forEach((switcher) => {
            switcher.addEventListener('change', (event) => {
                const language = event.target.value;

                if (!['en', 'fr', 'ar'].includes(language)) {
                    return;
                }

                try {
                    localStorage.setItem('allo-honda-language', language);
                    localStorage.removeItem('atlas-language');
                } catch {
                    // The locale cookie remains the fallback when localStorage is unavailable.
                }

                document.cookie = `allo_honda_locale=${language}; Path=/; Max-Age=31536000; SameSite=Lax`;
                window.location.reload();
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
