(function () {
    'use strict';
    var pref = 'system';
    try {
        var saved = localStorage.getItem('mt_theme');
        if (saved === 'light' || saved === 'dark' || saved === 'system') {
            pref = saved;
        }
    } catch (e) {}

    var resolved = pref;
    if (pref === 'system') {
        resolved = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
    }

    var root = document.documentElement;
    root.setAttribute('data-theme-pref', pref);
    root.setAttribute('data-theme', resolved);
    root.style.colorScheme = resolved;
})();

