# Hide Tracker

Tracks hides and skulls through the tanning shop. See [REQUIREMENTS.md](REQUIREMENTS.md).
New to the stack? Read [How the stack fits together](docs/STACK.md).

**Stack:** Laravel 13 · Livewire 4 · Tailwind 4 · MySQL (prod) / SQLite (dev) · installable PWA.

## Local development
```sh
composer install && npm install
cp .env.example .env && php artisan key:generate   # first time only
php artisan migrate
php artisan db:seed --class=DemoSeeder              # optional sample data
php artisan shop:login                              # create the login
composer run dev                                    # or: php artisan serve + npm run dev
php artisan test
```

The camera scanner needs HTTPS (or localhost). To try it on a phone, deploy, or use a tunnel.

## Deploying (DreamHost shared hosting)
In the DreamHost panel: site `hides.mael.stream`, PHP **8.4**, web directory `hides.mael.stream/public`, Let's Encrypt on, and a MySQL database.

```sh
./deploy.sh setup     # first time: installs composer, uploads, creates .env, sets PHP upload limits
# edit ~/hides.mael.stream/.env on the server: DB_* values and APP_TIMEZONE
./deploy.sh           # build → test → rsync → composer install → migrate → cache
ssh -t maelstream 'cd hides.mael.stream && /usr/local/php84/bin/php artisan shop:login'
```

After a deploy, open apps on phones update themselves: template/PHP changes show on the next tap, and CSS/JS changes trigger one automatic full reload on the next tap (via `public/version.js`, see `components/head.blade.php`). If a phone ever looks stale, swipe the app closed and reopen it.

Photos are stored privately in `storage/app/photos` (served only to logged-in users), and are not touched by deploys.

## Where things are
- `app/Livewire/` — one class per screen (Scan, Intake, Board, Ready, ItemShow, BatchShow, Customers, CustomerShow, Settings)
- `resources/views/livewire/` — their templates; `resources/views/components/` — shared bits (scanner, item row, status pill)
- `resources/js/scanner.js` — camera barcode scanning
- `app/Models/` — Customer → Batch → Item (+ Photo, ItemEvent, Payment), Status
- `public/sw.js`, `public/manifest.webmanifest` — PWA
