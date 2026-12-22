# Frontends

How to set up each one. First follow [Install](../README.md#install), which is the same for all.

- [Blade](#blade)
- [Livewire](#livewire)
- [Inertia with React or Vue](#inertia-with-react-or-vue)
- [Filament](#filament)
- [Colours and dark mode](#colours-and-dark-mode)

## Blade

Nothing more to do. The pages use no JavaScript.

To put them in your own layout, set `layout` in `config/perfwatch.php` to a view that has a `content` section, and a `title` section if you want one:

```php
'layout' => 'layouts.app',
```

```blade
<title>@yield('title')</title>
...
<main>@yield('content')</main>
```

To change the pages themselves, copy the views into your app:

```bash
php artisan vendor:publish --tag=perfwatch-views
```

They land in `resources/views/vendor/perfwatch`. Later updates to the package won't change your copies, so only keep the ones you edit.

### Components

| Component | Shows | Options |
| --- | --- | --- |
| `<x-perfwatch::sites />` | Every site this person can see | `range`, `server` |
| `<x-perfwatch::summary :site="3" />` | One site's headline figures, as a card | `range`, `server` |
| `<x-perfwatch::site :site="3" />` | One site in full, without controls | `range`, `metric`, `device`, `server` |

`range` is `24h`, `7d`, `28d` or `90d`. `metric` is `lcp`, `inp`, `cls`, `fcp` or `ttfb`. `device` is `mobile`, `desktop` or `tablet`.

## Livewire

Nothing more to do. The pages use the same `layout` setting as Blade.

| Component | Shows | Options |
| --- | --- | --- |
| `<livewire:perfwatch-sites />` | Every site, with a choice of period | `range`, `server` |
| `<livewire:perfwatch-site :site="3" />` | One site in full, with a choice of period, device and metric | `range`, `metric`, `device`, `server` |

The browser can't switch a component to another site or server, and the gates are asked again on every update. Choices are kept in the address as `pw_range`, `pw_metric` and `pw_device`.

## Inertia with React or Vue

`php artisan perfwatch:install` copies the page components to `resources/js/pages/perfwatch` (or `Pages`, if that's what your app uses). Then build:

```bash
npm run build
```

It reads `package.json` to tell React from Vue. If it can't, say which:

```bash
php artisan perfwatch:install --framework=vue
```

React apps with a `tsconfig.json` get TypeScript, others get JavaScript.

The files are yours to change. Your default layout, if your Inertia setup has one, wraps them like any other page. Otherwise add your layout to `sites` and `site`.

Your app must find pages by name in that folder, as Laravel's starter kits do. For Vue the usual pattern is `./pages/**/*.vue`, and for React `./pages/**/*.tsx` or `*.jsx`.

After updating the package, run `perfwatch:install` again. It leaves files you've changed alone and says so. `--force` replaces them, and your changes are lost.

The browser only gets finished text and numbers for the page it's on. It never gets the token.

## Filament

Add the plugin to your panel:

```php
use PerfWatch\Laravel\Filament\PerfWatchPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugin(PerfWatchPlugin::make());
}
```

To show the sites on the panel's dashboard too:

```php
->plugin(PerfWatchPlugin::make()->widget())
```

The pages use your panel's address, login and dark mode, so `path`, `middleware`, `layout` and `theme` have no effect. The `viewPerfWatch` gate still decides who sees them, on top of who can open the panel. Others don't get the menu item.

## Colours and dark mode

All styles apply only inside the `pw` class, so they can't change the rest of your page. Text uses your page's own font.

Set `theme` in `config/perfwatch.php`: `auto` follows the visitor's system, and `class` follows a `dark` class on a parent element, as Tailwind can. `light` and `dark` are fixed.

To use your own colours, set these in your CSS. The repeated `.pw` makes sure yours win, in light and dark alike:

```css
html .pw.pw.pw {
  --pw-brand: #7c3aed;
  --pw-card: #ffffff;
  --pw-line: #e4e4e7;
  --pw-text: #18181b;
  --pw-muted: #52525b;
}
```

With `theme` on `auto` or `class`, pick colours that work in both, or set the dark ones separately: inside `@media (prefers-color-scheme: dark)` for `auto`, or for `html.dark .pw.pw.pw` with `class`. Ratings always come with a word and their own shape, never colour alone.
