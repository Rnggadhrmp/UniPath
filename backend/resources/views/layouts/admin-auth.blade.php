<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title', 'Admin UniPath') · UniPath</title>
    <script>
        (() => {
            let theme;
            try { theme = localStorage.getItem('unipath.admin.theme'); } catch {}
            document.documentElement.dataset.adminTheme = ['light', 'dark'].includes(theme)
                ? theme : (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body_class', 'min-h-screen bg-slate-50 font-sans text-slate-900 antialiased')">
    @yield('content')
</body>
</html>
