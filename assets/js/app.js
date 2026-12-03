/* ContentDesk — client-side interaction (server-side validation is still authoritative) */
(function () {
    'use strict';

    // Mobile navigation
    var btn = document.getElementById('menuBtn');
    var side = document.getElementById('sidebar');
    if (btn && side) {
        btn.addEventListener('click', function () {
            var open = side.classList.toggle('open');
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
            if (side.classList.contains('open') && !side.contains(e.target) && e.target !== btn) {
                side.classList.remove('open');
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Dismiss flash messages (and auto-hide success messages)
    document.querySelectorAll('.flash-x').forEach(function (x) {
        x.addEventListener('click', function () { x.parentNode.remove(); });
    });
    setTimeout(function () {
        document.querySelectorAll('.flash-success').forEach(function (f) { f.remove(); });
    }, 6000);

    // Confirm before destructive actions (Chapter 4.3.3)
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
        });
    });

    // Change status straight from the list
    document.querySelectorAll('select[data-autosubmit]').forEach(function (s) {
        s.addEventListener('change', function () { s.form.submit(); });
    });

    // Caption counter with soft per-platform guidance
    var form = document.getElementById('contentForm');
    if (form) {
        var limits = {};
        try { limits = JSON.parse(form.getAttribute('data-limits') || '{}'); } catch (e) {}
        var cap = document.getElementById('caption');
        var plat = document.getElementById('platform');
        var out = document.getElementById('counter');
        var update = function () {
            var n = cap.value.length;
            var lim = limits[plat.value];
            if (lim) {
                out.textContent = n + ' / ' + lim.toLocaleString() + ' characters recommended for ' + plat.value;
                out.classList.toggle('over', n > lim);
            } else {
                out.textContent = n + ' characters';
                out.classList.remove('over');
            }
        };
        cap.addEventListener('input', update);
        plat.addEventListener('change', update);
        update();

        // Light client-side check; the server validates again
        form.addEventListener('submit', function (e) {
            var t = form.querySelector('[name=title]');
            if (!t.value.trim()) {
                e.preventDefault();
                t.focus();
                t.setCustomValidity('Enter a title or content idea.');
                t.reportValidity();
                t.setCustomValidity('');
            }
        });
    }
})();
