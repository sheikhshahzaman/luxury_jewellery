// Phone/tablet shop bar: opens and closes the Categories and Filter & Sort drawers, keeps the bar under the sticky header,
// and brings the active quick chip into view. Everything the drawers contain is plain links and a plain GET form.
(function () {
    var root = document.querySelector('[data-m-shop]');
    if (!root) return;

    var drawers = {};
    root.querySelectorAll('[data-m-drawer]').forEach(function (d) { drawers[d.dataset.mDrawer] = d; });
    var opener = null;

    function close() {
        Object.keys(drawers).forEach(function (k) { drawers[k].hidden = true; drawers[k].classList.remove('is-open'); });
        document.documentElement.classList.remove('m-lock');
        if (opener) { opener.focus(); opener = null; }
    }

    function open(name, from) {
        Object.keys(drawers).forEach(function (k) { drawers[k].hidden = k !== name; drawers[k].classList.remove('is-open'); });
        var d = drawers[name];
        d.hidden = false;
        requestAnimationFrame(function () { d.classList.add('is-open'); });
        document.documentElement.classList.add('m-lock');
        if (from) opener = from;
        var focusable = d.querySelector('a, button, input');
        if (focusable) focusable.focus({ preventScroll: true });
    }

    root.querySelectorAll('[data-m-open]').forEach(function (b) { b.addEventListener('click', function () { open(b.dataset.mOpen, b); }); });
    root.querySelectorAll('[data-m-switch]').forEach(function (b) { b.addEventListener('click', function () { open(b.dataset.mSwitch); }); });
    root.querySelectorAll('[data-m-close]').forEach(function (b) { b.addEventListener('click', close); });
    Object.keys(drawers).forEach(function (k) {
        drawers[k].addEventListener('click', function (e) { if (e.target === drawers[k]) close(); });
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

    // The bar sticks just under the site header.
    var bar = root.querySelector('[data-m-bar]');
    var header = document.querySelector('.nav-wrap');
    function place() { if (bar && header) bar.style.top = Math.round(header.getBoundingClientRect().height) + 'px'; }
    place();
    window.addEventListener('resize', place);

    var on = root.querySelector('.m-chips a.on');
    if (on) on.scrollIntoView({ inline: 'center', block: 'nearest' });
})();