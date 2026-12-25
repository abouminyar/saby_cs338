@props(['title' => null])
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
{{-- URLs the scripts need, so they also work when the app is served from a sub-path. --}}
<meta name="saby-login-url" content="{{ route('login') }}">
<title>{{ $title ? $title.' · ' : '' }}SABY — مراقبة الطفل الذكية</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23171717'/%3E%3Cpath d='M6 17a2 2 0 0 0 2-2v-3a2 2 0 0 1 4 0v9a2 2 0 0 0 4 0V10a2 2 0 0 1 4 0v9a2 2 0 0 0 4 0v-2a2 2 0 0 1 2-2' fill='none' stroke='white' stroke-width='2' stroke-linecap='round'/%3E%3C/svg%3E">
{{-- C2: no third-party services; fonts come from the device (no Google Fonts request leaking visits). --}}
<script>
    (() => {
        let theme = 'system';
        try { theme = localStorage.getItem('saby-theme') || 'system'; } catch (e) {}
        const dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
    })();
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
