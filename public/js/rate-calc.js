// Gold Rate Calculator: picking a purity swaps the per-tola and per-gram figures (all four are already on the
// page, worked out on the server from the live board), highlights the button, and never reloads the page.
(function () {
    document.querySelectorAll('[data-rate-calc]').forEach(function (box) {
        var buttons = [].slice.call(box.querySelectorAll('.rp-calc-btn'));
        var tola = box.querySelector('[data-calc-tola]');
        var gram = box.querySelector('[data-calc-gram]');
        var label = box.querySelector('[data-calc-label]');
        var pct = box.querySelector('[data-calc-pct]');
        var money = function (n) { return 'Rs ' + Math.round(Number(n)).toLocaleString('en-US'); };

        function select(btn, focus) {
            buttons.forEach(function (b) {
                var on = b === btn;
                b.setAttribute('aria-checked', on ? 'true' : 'false');
                b.tabIndex = on ? 0 : -1;
            });
            tola.textContent = money(btn.dataset.tola);
            gram.textContent = money(btn.dataset.gram);
            label.textContent = btn.dataset.label;
            pct.textContent = btn.dataset.pct;
            box.classList.remove('is-swap'); void box.offsetWidth; box.classList.add('is-swap');
            if (focus) btn.focus();
        }

        buttons.forEach(function (btn, i) {
            btn.addEventListener('click', function () { select(btn, false); });
            btn.addEventListener('keydown', function (e) {
                var next = { ArrowRight: i + 1, ArrowDown: i + 1, ArrowLeft: i - 1, ArrowUp: i - 1 }[e.key];
                if (next === undefined) return;
                e.preventDefault();
                select(buttons[(next + buttons.length) % buttons.length], true);
            });
        });
    });
})();