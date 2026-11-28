# How the stack fits together: Laravel, Livewire, Tailwind

Three tools, three jobs:

- **Laravel** runs on the server: URLs, database, login, files, configuration.
- **Livewire** makes pages interactive without writing JavaScript.
- **Tailwind** handles how things look.

Examples below point at this app's own code.

## The big picture

What happens when someone taps a status button on an item page:

```
Phone                          DreamHost server
─────                          ────────────────
tap "Tanning" ──── request ──→ Laravel receives it
                               └→ Livewire calls ItemShow::setStatus()
                                  └→ Eloquent model saves to MySQL
                                  └→ Blade re-renders the HTML
page updates  ←── new HTML ─── Livewire sends back what changed
(styled by Tailwind classes, compiled to CSS ahead of time)
```

## Laravel: the server framework

Laravel handles everything PHP is responsible for.

| Concept | What it is | In this app |
|---|---|---|
| **Routes** | Map URLs to code | [`routes/web.php`](../routes/web.php): `/items/{item}` goes to the `ItemShow` screen |
| **Models (Eloquent)** | One PHP class per database table; rows become objects | [`app/Models/Item.php`](../app/Models/Item.php). `$item->batch->customer->name` follows relationships with no SQL |
| **Migrations** | Database table definitions as code, applied in order | [`database/migrations/`](../database/migrations). `deploy.sh` runs `artisan migrate`, which applies new ones to MySQL |
| **Blade** | HTML templates with `{{ $variable }}`, `@if`, `@foreach` | [`resources/views/`](../resources/views) |
| **Artisan** | The command-line tool | `php artisan test`, `php artisan shop:login`, `php artisan migrate` |
| **.env / config** | Settings that differ per machine | The database password lives only in `.env` on the server; `config/*.php` reads it |

Example of logic on the model: `Item::moveTo()` in `app/Models/Item.php`. Every screen that changes an item's status calls it, so the history entry and the picked-up timestamp are always handled the same way.

## Livewire: interactivity in PHP

Normally an interactive page means writing JavaScript that calls an API. Livewire lets you write a **PHP class plus a Blade template**, and it handles the browser side.

Each screen is a pair of files:

- [`app/Livewire/ItemShow.php`](../app/Livewire/ItemShow.php): its **public properties** are the page's state, and its **public methods** are the actions.
- [`resources/views/livewire/item-show.blade.php`](../resources/views/livewire/item-show.blade.php): the HTML, which uses those properties.

You connect them with `wire:` attributes:

```blade
<button wire:click="setStatus({{ $status->id }})">Tanning</button>   {{-- calls the PHP method --}}
<input wire:model="sendOutTo">                                        {{-- syncs to the $sendOutTo property --}}
<form wire:submit="sendOut">                                          {{-- calls sendOut() on submit --}}
```

When you tap the button, Livewire sends a small request. The server runs `setStatus()` and re-renders the template, and Livewire updates only the parts of the page that changed, without a full page reload.

Other Livewire features this app uses:

- **`wire:navigate`** on links switches pages without a full browser reload, so the app feels native.
- **`WithFileUploads`** handles photo uploads in Intake and ItemShow.
- **`#[Url]`** keeps state in the address bar, e.g. `/board?show=overdue`, so filtered views can be bookmarked.

**Alpine.js** comes bundled with Livewire, for things that happen purely on the phone with no trip to the server. The camera scanner is Alpine: `x-data="scanner"` in [`resources/views/components/scanner.blade.php`](../resources/views/components/scanner.blade.php), backed by [`resources/js/scanner.js`](../resources/js/scanner.js).

Rule of thumb: use **Livewire** when the server or database is involved, and **Alpine** for purely visual or device behaviour.

## Tailwind: styling with classes

Instead of writing CSS files, stack small utility classes directly in the HTML:

```html
<div class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">
```

That means rounded corners, a light amber background, padding, small text and dark amber text. You change the look by editing classes on the element itself, never hunting through a stylesheet.

Specific to this app:

- **Mobile first:** classes without a prefix apply to phones. `sm:grid-cols-2` means "two columns from tablet width up." Every screen is built this way.
- **Colors** are defined once in [`resources/css/app.css`](../resources/css/app.css) (`--color-hide-700` and so on), which is why classes like `bg-hide-700` exist.
- **Shortcuts:** `btn-primary`, `card`, `input` and others are defined in `app.css` with `@utility`, so buttons look the same everywhere.
- **Build step:** `npm run build` scans the templates and generates only the CSS actually used. `deploy.sh` runs it for you. If a new class doesn't show up locally, run `npm run dev` while working.

## Where to make common changes

| I want to… | Edit |
|---|---|
| Change what a screen shows or how it looks | `resources/views/livewire/<screen>.blade.php` |
| Change what a button does | `app/Livewire/<Screen>.php` |
| Add a field to items | New migration, then `$fillable` in `app/Models/Item.php`, then the Intake and ItemShow forms |
| Change colors or button styles | `resources/css/app.css` |
| Add a page | A route in `routes/web.php` plus a new Livewire class and view |

## Learning resources

- [Laravel docs](https://laravel.com/docs): start with Routing, Eloquent and Blade.
- [Livewire docs](https://livewire.laravel.com/docs): Components, Properties, Actions.
- [Tailwind docs](https://tailwindcss.com/docs): search for any class to see what it does.
- [Laracasts](https://laracasts.com): video courses on all three.
