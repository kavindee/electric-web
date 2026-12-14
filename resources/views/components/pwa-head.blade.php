{{-- Progressive Web App tags, shared by the app and login layouts. --}}
<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#1E5FD9">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Electro">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png?v=2">
<link rel="icon" type="image/png" sizes="64x64" href="/icons/favicon-64.png?v=2">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }
</script>
