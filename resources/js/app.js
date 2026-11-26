import scanner from './scanner';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('scanner', scanner);
});

if ('serviceWorker' in navigator && location.protocol === 'https:') {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
