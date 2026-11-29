// Intentionally empty. components/head.blade.php loads this as /version.js?v=<build hash>
// with data-navigate-track: after a deploy the hash changes, and Livewire's wire:navigate
// does a full page reload so open PWAs pick up the new CSS/JS.
