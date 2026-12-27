try {
    var stored = localStorage.getItem('color-scheme');
    var meta = document.querySelector('meta[name="color-scheme"]');
    if (meta && (stored === 'light' || stored === 'dark')) {
        meta.setAttribute('content', stored);
        document.documentElement.classList.add(stored);
    }
} catch (_) {
    // Storage may be blocked; fall back to system color-scheme.
}
