// Scripts of the demo pages, loaded synchronously in <head> (no inline script):
// - the theme is applied before the first paint, from the stored choice or the system preference;
// - the theme switch also sets the "dark" class that the auditor views (viewer, history component) follow,
//   and the theme of the viewer, so that it opens in the same one;
// - a form with data-confirm asks before it is submitted.
(function () {
    var root = document.documentElement;

    function apply(theme) {
        root.setAttribute('data-theme', theme);
        root.classList.toggle('dark', theme === 'dark');
    }

    apply(localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));

    document.addEventListener('DOMContentLoaded', function () {
        var toggle = document.getElementById('theme-toggle');
        if (toggle) {
            toggle.addEventListener('click', function () {
                var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                apply(next);
                localStorage.setItem('theme', next);
                localStorage.setItem('dh_auditor_theme', next);
            });
        }
    });

    document.addEventListener('submit', function (event) {
        var message = event.target.getAttribute && event.target.getAttribute('data-confirm');
        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });
})();
