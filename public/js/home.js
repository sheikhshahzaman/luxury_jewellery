// Home hero: switches between the three slides (autoplay, dots, arrows, swipe, keyboard) and counts up
// the rates on the third slide. Everything visual is CSS; the page still shows slide 1 without this file.
(function () {
    var hero = document.querySelector('[data-hero]');
    if (!hero) return;

    var slides = [].slice.call(hero.querySelectorAll('[data-hero-slide]'));
    var dots = [].slice.call(hero.querySelectorAll('[data-hero-dot]'));
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var DURATION = 7000;
    var index = 0;
    var timer = null;

    hero.style.setProperty('--hx-dur', DURATION + 'ms');

    function countUp(slide) {
        if (reduced) return;
        slide.querySelectorAll('[data-count]').forEach(function (el) {
            var target = parseInt(el.getAttribute('data-count'), 10);
            if (!target) return;
            var start = null;
            var from = target * 0.94;
            function step(ts) {
                if (start === null) start = ts;
                var p = Math.min((ts - start) / 1400, 1);
                var eased = 1 - Math.pow(1 - p, 3);
                // The live-rate poller may already have replaced the figure: only animate while it still shows ours.
                if (el.getAttribute('data-count') !== String(target)) return;
                el.textContent = 'Rs ' + Math.round(from + (target - from) * eased).toLocaleString('en-US');
                if (p < 1) requestAnimationFrame(step);
            }
            requestAnimationFrame(step);
        });
    }

    function show(i) {
        index = (i + slides.length) % slides.length;
        slides.forEach(function (s, n) {
            var on = n === index;
            s.classList.toggle('is-active', on);
            s.setAttribute('aria-hidden', on ? 'false' : 'true');
            // Links inside hidden slides must not be reachable by keyboard.
            s.querySelectorAll('a,button').forEach(function (el) { el.tabIndex = on ? 0 : -1; });
        });
        dots.forEach(function (d, n) {
            d.setAttribute('aria-selected', n === index ? 'true' : 'false');
            // Restart the progress bar on the active dot.
            if (n === index) { d.firstElementChild.style.animation = 'none'; void d.offsetWidth; d.firstElementChild.style.animation = ''; }
        });
        countUp(slides[index]);
        schedule();
    }

    function schedule() {
        clearTimeout(timer);
        if (reduced || hero.hasAttribute('data-paused')) return;
        timer = setTimeout(function () { show(index + 1); }, DURATION);
    }

    function pause() { hero.setAttribute('data-paused', ''); clearTimeout(timer); }
    function resume() { hero.removeAttribute('data-paused'); show(index); }

    hero.querySelector('[data-hero-prev]').addEventListener('click', function () { show(index - 1); });
    hero.querySelector('[data-hero-next]').addEventListener('click', function () { show(index + 1); });
    dots.forEach(function (d, n) { d.addEventListener('click', function () { show(n); }); });

    hero.addEventListener('mouseenter', pause);
    hero.addEventListener('mouseleave', resume);
    hero.addEventListener('focusin', pause);
    hero.addEventListener('focusout', function () { if (!hero.matches(':hover')) resume(); });
    document.addEventListener('visibilitychange', function () { document.hidden ? pause() : resume(); });

    hero.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') show(index - 1);
        if (e.key === 'ArrowRight') show(index + 1);
    });

    var x0 = null;
    hero.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    hero.addEventListener('touchend', function (e) {
        if (x0 === null) return;
        var dx = e.changedTouches[0].clientX - x0;
        if (Math.abs(dx) > 50) show(index + (dx < 0 ? 1 : -1));
        x0 = null;
    }, { passive: true });

    show(0);
})();

// FAQ accordion: native <details>, with a smooth height animation on open and close.
(function () {
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('.hf-item').forEach(function (item) {
        var summary = item.querySelector('summary');
        var body = item.querySelector('.hf-body');
        var anim = null;
        summary.addEventListener('click', function (e) {
            if (reduced || !body.animate) return;
            e.preventDefault();
            if (anim) anim.cancel();
            var opening = !item.open;
            if (opening) item.open = true;
            var full = body.scrollHeight;
            anim = body.animate(
                { height: opening ? ['0px', full + 'px'] : [full + 'px', '0px'], opacity: opening ? [0, 1] : [1, 0] },
                { duration: 320, easing: 'cubic-bezier(.2,.8,.2,1)' }
            );
            anim.onfinish = function () { if (!opening) item.open = false; anim = null; };
            anim.oncancel = function () { anim = null; };
        });
    });
})();
