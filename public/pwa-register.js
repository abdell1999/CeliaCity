(function () {
    'use strict';
    if (!('serviceWorker' in navigator)) {
        return;
    }
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {
            // Registration may fail on non-HTTPS origins other than localhost; ignore cleanly.
        });
    });
})();
