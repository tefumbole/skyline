<div id="xmas-flowers" aria-hidden="true"></div>
<style>
#xmas-flowers{position:fixed;inset:0;pointer-events:none;z-index:2147483000;overflow:hidden}
.xmas-petal{position:absolute;top:-8vh;width:18px;height:18px;opacity:.92;animation-name:xmas-fall;animation-timing-function:linear;animation-iteration-count:infinite;will-change:transform}
.xmas-petal svg{display:block;width:100%;height:100%;filter:drop-shadow(0 1px 1px rgba(80,20,20,.18))}
@keyframes xmas-fall{
    0%{transform:translate3d(0,-10vh,0) rotate(0deg)}
    100%{transform:translate3d(var(--drift, 24px),110vh,0) rotate(360deg)}
}
@media (prefers-reduced-motion:reduce){
    #xmas-flowers{display:none}
}
@media (max-width:640px){
    .xmas-petal{width:14px;height:14px}
}
</style>
<script>
(function () {
    var root = document.getElementById('xmas-flowers');
    if (!root) return;
    if (document.body) document.body.appendChild(root);
    var now = new Date();
    var month = now.getMonth();
    var end;
    if (month === 11) {
        end = new Date(now.getFullYear() + 1, 0, 6);
    } else if (month === 0 && now.getDate() <= 5) {
        end = new Date(now.getFullYear(), 0, 6);
    } else {
        root.remove();
        return;
    }
    if (now >= end) { root.remove(); return; }
    setInterval(function () {
        if (new Date() >= end) root.remove();
    }, 60000);

    var colors = ['#c8102e', '#e23b4a', '#f4d35e', '#fff6df', '#f7c6d0', '#9b1b30', '#f0a202'];
    var count = window.matchMedia('(max-width: 640px)').matches ? 16 : 26;
    function petalSvg(color) {
        return '<svg viewBox="0 0 32 32" aria-hidden="true"><ellipse cx="16" cy="11" rx="6.2" ry="9.2" fill="' + color + '"/><ellipse cx="11" cy="18" rx="6.2" ry="9.2" fill="' + color + '" transform="rotate(-55 11 18)"/><ellipse cx="21" cy="18" rx="6.2" ry="9.2" fill="' + color + '" transform="rotate(55 21 18)"/><circle cx="16" cy="16.5" r="2.4" fill="#f6e27a"/></svg>';
    }
    for (var i = 0; i < count; i++) {
        var petal = document.createElement('span');
        petal.className = 'xmas-petal';
        petal.style.left = (Math.random() * 100) + 'vw';
        petal.style.animationDuration = (8 + Math.random() * 10) + 's';
        petal.style.animationDelay = (-Math.random() * 12) + 's';
        petal.style.setProperty('--drift', ((Math.random() * 80) - 40) + 'px');
        petal.style.width = petal.style.height = (12 + Math.random() * 14) + 'px';
        petal.innerHTML = petalSvg(colors[i % colors.length]);
        root.appendChild(petal);
    }
})();
</script>
