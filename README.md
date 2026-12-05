# Rootone

Rootone is a REST API that keeps all the design values of a team (colors, spacing, typography, radius) in one place. These values are called **design tokens**.

```
Figma  →  sync into Rootone  →  check quality  →  publish a version  →  developers export CSS or JSON
```

Built with Laravel 13, PHP 8.3, SQLite and Sanctum.

## Use it in your project

The `bin/rootone` script downloads the latest published tokens into your project. It is plain PHP (8.1 or newer) without Laravel, so you can copy this one file into any project.

```bash
php bin/rootone pull --system=rootone-demo --format=css --out=src/tokens.css
```

```
Saved src/tokens.css (rootone-demo, latest version, css, 512 bytes)
```

```css
:root {
  --primary-500: #1E3A5F;
  --spacing-md: 16px;
}
```

### Save your settings once

`init` writes the settings to `.rootone.json`, so after that a plain `pull` is enough:

```bash
php bin/rootone init --url=http://127.0.0.1:8000/api/v1 --system=rootone-demo --format=css --out=src/tokens.css
php bin/rootone pull
```

```json
{
  "url": "http://127.0.0.1:8000/api/v1",
  "system": "rootone-demo",
  "format": "css",
  "out": "src/tokens.css"
}
```

- The script looks for `.rootone.json` in the current folder and in every folder above it. A relative `out` path counts from the file's folder.
- Options on the command line win over the file. For example, `php bin/rootone pull --format=tailwind --out=tailwind.config.js`.
- On macOS and Linux you can also run it as `bin/rootone pull`.

| Option | Meaning |
|---|---|
| `--url` | The API, like `http://127.0.0.1:8000/api/v1` |
| `--system` | The slug of the design system |
| `--format` | `css` (default), `json`, `tailwind`, `ios` or `android` |
| `--out` | Where to save the file; missing folders are created |
| `--version` | A published version number; default is the latest |
| `--token` | Only for private systems (see below) |
| `--config` | Another config file instead of `.rootone.json` |

**Private systems** need a login token. Use the `ROOTONE_TOKEN` environment variable, so the token is never saved in a file that might be committed:

```bash
ROOTONE_TOKEN=your-token php bin/rootone pull
```

You can also put `"token"` in `.rootone.json`. If you do, add the file to `.gitignore`.

When something goes wrong, the script explains it and exits with code 1, so a build script stops. For example: the system is private, the version doesn't exist, or the API isn't running. Nothing is written in that case.

Without the script, the same download with curl is:

```bash
curl -f "http://127.0.0.1:8000/api/v1/systems/rootone-demo/export?format=css" --create-dirs -o src/tokens.css
```

## Setup

### With Docker

```bash
docker compose up --build
```

The API runs at `http://127.0.0.1:8000/api/v1`, with demo data already inside.

### Without Docker

You need PHP 8.3 or newer and Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Webhooks are sent in the background. To send them, run `php artisan queue:work` in a second terminal. Docker does this for you.

To reset everything to the demo data, run `php artisan migrate:fresh --seed`. This deletes all other data.

### Demo users

The password is always `password`. All three are members of the public system `rootone-demo`.

| Email | Role |
|---|---|
| owner@example.com | owner |
| editor@example.com | editor |
| viewer@example.com | viewer |

### Postman and tests

- Import `postman/Rootone.postman_collection.json` into Postman and run the folders from top to bottom. The login request saves the token for you.
- Run the automatic tests with `php artisan test`.

## Endpoints

All URLs start with `/api/v1`. `{system}` is the slug of a design system, for example `rootone-demo`.

| Method | URL | What it does | Who |
|---|---|---|---|
| POST | `/auth/register` | Create an account | anyone |
| POST | `/auth/login` | Get a token | anyone |
| POST | `/auth/logout` | Delete the current token | logged in |
| GET | `/auth/me` | Show my account | logged in |
| GET | `/systems` | List my systems | logged in |
| POST | `/systems` | Create a system | logged in |
| GET | `/systems/{system}` | Show a system | viewer |
| PATCH | `/systems/{system}` | Update a system | owner |
| DELETE | `/systems/{system}` | Delete a system | owner |
| GET | `/systems/{system}/members` | List members | viewer |
| POST | `/systems/{system}/members` | Add a member | owner |
| PATCH | `/systems/{system}/members/{user}` | Change a role | owner |
| DELETE | `/systems/{system}/members/{user}` | Remove a member | owner |
| GET | `/systems/{system}/tokens` | List tokens. Options: `filter[type]`, `filter[group]`, `search`, `sort`, `page` | viewer |
| POST | `/systems/{system}/tokens` | Create a token | editor |
| POST | `/systems/{system}/tokens/import` | Create many tokens, all or nothing | editor |
| GET | `/systems/{system}/tokens/{token}` | Show a token | viewer |
| PATCH | `/systems/{system}/tokens/{token}` | Update a token | editor |
| DELETE | `/systems/{system}/tokens/{token}` | Delete a token | editor |
| POST | `/contrast/check` | Compare two colors | anyone |
| POST | `/systems/{system}/contrast-pairs` | Save a color pair (at least 3:1) | editor |
| GET | `/systems/{system}/audit` | Report on all pairs | viewer |
| POST | `/systems/{system}/figma/sync` | Import color and text styles from Figma | editor |
| GET | `/systems/{system}/versions` | List versions | viewer* |
| POST | `/systems/{system}/versions` | Publish a version | owner |
| GET | `/systems/{system}/webhooks` | List webhooks | owner |
| POST | `/systems/{system}/webhooks` | Add a webhook | owner |
| GET | `/systems/{system}/webhooks/{webhook}` | Show a webhook | owner |
| PATCH | `/systems/{system}/webhooks/{webhook}` | Change the URL or secret | owner |
| DELETE | `/systems/{system}/webhooks/{webhook}` | Delete a webhook | owner |
| GET | `/systems/{system}/webhooks/{webhook}/deliveries` | The delivery log | owner |
| GET | `/systems/{system}/versions/{number}` | Show a version | viewer* |
| GET | `/systems/{system}/versions/{number}/diff?from={number}` | Compare two versions | viewer* |
| GET | `/systems/{system}/export?format=css&version={number}` | Download as `css`, `json`, `tailwind`, `ios` or `android` | viewer* |

An editor can do everything a viewer can, and an owner can do everything.

\* If the system is public, anyone can do this without logging in.

Limits: 60 requests per minute when logged in, 20 for guests.

Every error looks the same:

```json
{ "message": "The name field is required.", "errors": { "name": ["The name field is required."] } }
```

## Export formats

Choose the format with `?format=`; the default is `css`. Add `&version=2` for an older version.

| Format | File | Contains | Use it like |
|---|---|---|---|
| `css` | `tokens.css` | All tokens as CSS variables, with dark mode blocks | `color: var(--primary-500)` |
| `json` | `tokens.json` | All tokens; fonts split into parts, `{light, dark}` for dark values | Any app or script |
| `tailwind` | `tailwind.config.js` | `theme.extend` with colors, spacing, borderRadius, fontSize, fontFamily | `bg-primary-500`, `p-spacing-md` |
| `ios` | `RootoneColors.swift` | A `UIColor` extension with the colors; colors with a dark value switch by themselves | `view.backgroundColor = .primary500` |
| `android` | `res/values/rootone.xml` | `<color>` (from colors.xml) and `<dimen>` (from dimens.xml) in one file | `@color/primary_500`, `@dimen/spacing_md` |

Notes:

- Aliases always become their final value, except in CSS, where they stay `var(--other-token)`.
- Tailwind and Android use the light values. For dark mode on the web, use the CSS export.
- Android: Android reads every file in `res/values/`, so one file works the same as separate colors.xml and dimens.xml. `px` becomes `dp` (`sp` for text sizes) and `1rem` becomes `16dp`. Font names are skipped, because Android loads fonts differently.
- iOS exports colors only.

## Token aliases

A token can refer to another token instead of having its own value. Write the other token's name in curly braces:

```json
{ "name": "button-bg", "type": "color", "value": "{primary-500}" }
```

The API shows both the alias and the value it leads to:

```json
{ "name": "button-bg", "value": "#1E3A5F", "alias_of": "primary-500" }
```

- When `primary-500` changes, `button-bg` changes with it. An alias may refer to another alias.
- The token must be in the same system and have the same type. Otherwise: 422.
- Loops like `a → b → a` are refused with 422.
- A token that others refer to can't be deleted (422). Change or delete the aliases first.
- Sending a normal value, like `#FF0000`, turns an alias back into a normal token.
- In a bulk import, an alias may refer to a token earlier in the same list.
- Exports: CSS keeps the link (`--button-bg: var(--primary-500);`), JSON gives the final value (`"button-bg": "#1E3A5F"`).

## Dark mode

Any token can have a `dark_value`. It is checked the same way as `value`, so a color needs a hex code. Leave it empty if the token looks the same in dark mode.

```json
{ "name": "surface", "type": "color", "value": "#FFFFFF", "dark_value": "#111827" }
```

- An alias can't have its own dark value: it takes the one of the token it refers to, and follows its changes.
- Contrast pairs are checked in both modes. Creating a pair fails if either mode is below 3:1. The answer shows `ratio`/`level` and `dark_ratio`/`dark_level`; in the audit a pair counts by its worse result.

The CSS export adds two blocks with only the tokens that change:

```css
:root {
  --surface: #FFFFFF;
  --card-bg: var(--surface);
}

@media (prefers-color-scheme: dark) {
  :root:not([data-theme="light"]) {
    --surface: #111827;
  }
}

[data-theme="dark"] {
  --surface: #111827;
}
```

- By default the page follows the device setting.
- `<html data-theme="dark">` forces dark mode, and `<html data-theme="light">` forces light mode.
- Put `data-theme` on `<html>`, so aliases like `--card-bg` switch too.

The JSON export gives both values: `"surface": { "light": "#FFFFFF", "dark": "#111827" }`. Tokens without a dark value stay a plain value.

## Figma sync

Set `figma_file_key` and `figma_token` on a system (`PATCH /systems/{system}`), then call `POST /systems/{system}/figma/sync`.

- **Color styles** become `color` tokens, like `#1E3A5F`.
- **Text styles** become `typography` tokens, written as a CSS font shorthand: weight, size/line height, family.
- The name becomes kebab-case and the part before the first `/` becomes the group: `Heading/H1` → `heading-h1` in the group `heading`.
- Running the sync again updates changed values and leaves the rest alone.

```json
{ "data": {
    "colors":     { "created": 24, "updated": 0, "unchanged": 0 },
    "typography": { "created": 8,  "updated": 0, "unchanged": 0 } } }
```

In the exports, the CSS file uses the shorthand directly and the JSON file splits it into parts:

```css
--heading-h1: 600 32px/40px "Inter";
```

```json
"heading-h1": { "fontFamily": "Inter", "fontWeight": 600, "fontSize": "32px", "lineHeight": "40px" }
```

Older typography values like `Inter, sans-serif` still work and stay a plain string in JSON.

## Webhooks

A webhook is a URL that Rootone calls when a new version is published, for example to start a build of your app. Owners add them per system:

```json
POST /systems/rootone-demo/webhooks
{ "url": "https://example.com/hooks/rootone", "secret": "optional, at least 16 characters" }
```

If you send no secret, Rootone makes one. The secret is shown only in this answer, and again only when you change it. It is stored encrypted.

When a version is published, every webhook gets a `POST` with this JSON body:

```json
{
  "event": "version.published",
  "system": { "slug": "rootone-demo", "name": "Rootone Demo" },
  "version": { "number": 3, "notes": "New brand color", "published_by": "Demo Owner", "published_at": "2026-12-06T10:00:00+00:00" },
  "changes": { "added": 2, "removed": 1, "changed": 1 }
}
```

`changes` compares with the version before.

**Checking the signature.** Every request has the header `X-Rootone-Signature: sha256=...`. That is an HMAC-SHA256 of the raw body, made with the secret. The receiver makes the same HMAC and compares, to be sure the request came from Rootone and was not changed:

```php
$expected = 'sha256='.hash_hmac('sha256', file_get_contents('php://input'), $secret);
$valid = hash_equals($expected, $_SERVER['HTTP_X_ROOTONE_SIGNATURE']);
```

The headers `X-Rootone-Event` and `X-Rootone-Delivery` (the delivery id) are sent too.

**Sending and retries:**

- The sending happens in a queued job (`SendWebhook`, database queue), so publishing never waits for other servers.
- An answer other than 2xx, or no answer within 10 seconds, counts as a failure. The job then tries again after 10 seconds and after 60 seconds, so 3 tries in total.
- Every try is written to the delivery log (`GET .../deliveries`): `status` (`pending`, `retrying`, `success` or `failed`), `attempts`, `response_status`, `error`, and the `payload` that was sent. The server log shows it too.

To see real requests, create a free URL at webhook.site and use it as the webhook URL.

## Architecture

Every request follows the same path:

```
Route → Policy → Form Request → Controller → Model → API Resource
```

| Part | Job | Folder |
|---|---|---|
| Route | Connects a URL to a controller | `routes/api.php` |
| Policy | Is this user allowed? If not: 403 | `app/Policies` |
| Form Request | Is the input valid? If not: 422 | `app/Http/Requests` |
| Controller | Does the work, in a few lines | `app/Http/Controllers/Api` |
| Service | Bigger logic, used by controllers | `app/Services` |
| Model | Talks to the database | `app/Models` |
| API Resource | Chooses what the JSON shows | `app/Http/Resources` |
| Enum | Fixed lists, like the three roles | `app/Enums` |

The services:

- **ContrastCalculator** measures how readable two colors are together, with the WCAG formula.
- **FigmaService** reads the color and text styles of a Figma file and saves them as tokens.
- **AliasResolver** checks aliases like `{primary-500}` and finds the value they lead to.
- **VersionPublisher** copies all tokens into a new version. Versions never change after that. Then it calls **WebhookNotifier**, which queues one **SendWebhook** job per webhook.
- **TokenExporter** turns a version into a file and caches the result. Each format has its own class in `app/Exporters`, and they all follow the same `Exporter` interface (`export()` and `contentType()`). To add a format, write one class and add it to `TokenExporter::FORMATS`.

When a color changes, **TokenObserver** automatically recalculates its contrast pairs.
