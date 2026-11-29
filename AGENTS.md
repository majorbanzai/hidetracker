# Hide Tracker — notes for coding agents

See README.md (setup/deploy) and REQUIREMENTS.md (what the app does).

- Laravel 13, Livewire 4 **class-based** components (`app/Livewire/*` + `resources/views/livewire/*`), Tailwind 4 (custom classes are `@utility` in `resources/css/app.css`).
- Mobile first: design every screen for ~390px wide first; big tap targets.
- Production is DreamHost **shared** hosting: PHP 8.4 at `/usr/local/php84/bin/php`, MySQL, no Node, no queue worker, no root. Keep it that way (QUEUE_CONNECTION=sync, assets built locally by `deploy.sh`).
- Tag numbers are strings (leading zeros matter). Money is integer cents (`App\Support\Money`).
- Status changes go through `Item::moveTo()` so history is logged.
- Photos live on the private `photos` disk; never in `public/`.
- Run `php artisan test` before deploying; `deploy.sh` does this too.
- Commit before running `./deploy.sh`: it records the commit hash shown at the bottom of Settings (uncommitted deploys show `+changes`).
- The user's shell aliases `rm`/`cp` to interactive mode; use `/bin/rm`, `/bin/cp`.
