<link rel="manifest" href="{{ url('manifest.json') }}">
<meta name="theme-color" content="#0c1830">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Skyline">
<link rel="apple-touch-icon" href="{{ url('public/icons/skyline-192.png') }}">
<script>
(function () {
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('{{ url('service-worker.js') }}', { scope: '/' });
        });
    }
    if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone) {
        return;
    }
    var dismissed = false;
    try { dismissed = localStorage.getItem('skyline-install-dismissed') === '1'; } catch (e) {}
    if (dismissed) return;
    var deferred = null;
    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferred = event;
        if (document.getElementById('sky-install')) return;
        var bar = document.createElement('div');
        bar.id = 'sky-install';
        bar.setAttribute('style', 'position:fixed;left:12px;right:12px;bottom:12px;z-index:80;display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:16px;background:#0c1830;color:#fff;box-shadow:0 12px 32px rgba(0,0,0,.28);font:600 14px/1.3 Inter,ui-sans-serif,system-ui,sans-serif');
        bar.innerHTML = '<span style="flex:1">Install Skyline on this phone</span><button type="button" data-go style="border:0;border-radius:999px;background:#e1b368;color:#0c1830;font:800 13px/1 inherit;padding:8px 14px">Install</button><button type="button" data-no style="border:0;background:transparent;color:#e1b368;font:700 13px/1 inherit;padding:8px">Not now</button>';
        function mount() { document.body.appendChild(bar); }
        if (document.body) mount();
        else document.addEventListener('DOMContentLoaded', mount);
        bar.querySelector('[data-go]').addEventListener('click', function () {
            if (!deferred) return;
            deferred.prompt();
            deferred.userChoice.then(function () {
                deferred = null;
                bar.parentNode.removeChild(bar);
            });
        });
        bar.querySelector('[data-no]').addEventListener('click', function () {
            try { localStorage.setItem('skyline-install-dismissed', '1'); } catch (e) {}
            bar.parentNode.removeChild(bar);
        });
    });
})();
</script>
