import './bootstrap';

if (!window.Alpine && !document.querySelector('script[data-update-uri]')) {
    import('alpinejs').then(({ default: Alpine }) => {
        if (!window.Alpine) {
            window.Alpine = Alpine;
            Alpine.start();
        }
    });
}
