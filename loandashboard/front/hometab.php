<?php

/**
 * Loan Dashboard - small script loaded on every page (hook add_javascript).
 * On the Home page it moves the "Loan Dashboard" tab to the position chosen in the settings.
 * Served by PHP so the chosen position can be written into it.
 */

use GlpiPlugin\Loandashboard\Settings;

header('Content-Type: application/javascript; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$pos = 'last';
try {
    if (Session::getLoginUserID() !== false && Settings::canSeeHomeTab()) {
        $pos = Settings::all()['home_position'];
    }
} catch (\Throwable $e) {
    $pos = 'last';
}

if ($pos === 'last') {
    echo "/* Loan Dashboard: tab stays last */\n";
    return;
}

$posJson = json_encode($pos);
echo <<<JS
(function () {
    var pos = {$posJson};
    function key(a) {
        var h = a.getAttribute('href') || '';
        try { h = decodeURIComponent(h); } catch (e) {}
        var m = h.match(/forcetab=([^&]+)/);
        return m ? m[1] : '';
    }
    function move() {
        var ul = document.getElementById('tabspanel');
        if (!ul || ul.dataset.ldMoved) { return; }
        var items = Array.prototype.slice.call(ul.children);
        var mine = null, anchor = null, first = null;
        items.forEach(function (li) {
            var a = li.querySelector('a.nav-link');
            if (!a) { return; }
            var k = key(a);
            if (k.indexOf('Loandashboard') !== -1 && k.indexOf('HomeTab') !== -1) { mine = li; return; }
            if (!first && k.indexOf('Central$') === 0) { first = li; }
            if (pos.indexOf('after:') === 0 && k === 'Central$' + pos.slice(6)) { anchor = li; }
        });
        if (!mine) { return; }
        ul.dataset.ldMoved = '1';
        var oldIdx = items.indexOf(mine);
        if (pos === 'first' && first) {
            ul.insertBefore(mine, first);
        } else if (anchor) {
            ul.insertBefore(mine, anchor.nextSibling);
        } else {
            return;
        }
        // keep the phone tab selector in the same order (it selects tabs by index)
        var sel = document.getElementById('tabspanel-select');
        if (sel && sel.options[oldIdx]) {
            var opt = sel.options[oldIdx];
            var newIdx = Array.prototype.indexOf.call(ul.children, mine);
            sel.insertBefore(opt, sel.options[newIdx >= oldIdx ? newIdx + 1 : newIdx] || null);
            Array.prototype.forEach.call(sel.options, function (o, i) { o.value = String(i); });
        }
    }
    move();
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', move); }
})();
JS;
