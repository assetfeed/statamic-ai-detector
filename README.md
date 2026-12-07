# AI Detector for Statamic

Adds an AI writing check to Bard fields in the control panel, using the [AssetFeed AI content detector](https://assetfeed.com/ai-content-detector?utm_source=statamic-plugin&utm_medium=readme).

## Install

1. Run:
   ```sh
   composer require assetfeed/statamic-ai-detector
   ```
2. Add your [API key](https://assetfeed.com/api-keys?utm_source=statamic-plugin&utm_medium=readme) to `.env`:
   ```
   ASSETFEED_API_KEY=your-key
   ```
3. Add `ai_check` to the `buttons` of a Bard field:
   ```yaml
   handle: body
   field:
     type: bard
     buttons: [h2, h3, bold, italic, link, ai_check]
   ```

Optional config: `php artisan vendor:publish --tag=statamic-ai-detector-config`

## What you get

- A **Check for AI writing** button in the Bard toolbar, and a bar under the field with the AI share, Recheck and a marks switch.
- Marks: orange is likely AI, amber unsure, green likely human. Hover one to see its score.
- Checking leaves the entry, its revisions and the editor alone.
- Your key is used on the server only.

## Tested

- Run live on Statamic 6.44.2 (Laravel 13.45.0), PHP 8.4.27, Chrome, against the real API. Needs Statamic 6 and PHP 8.2+.
- 21 Pest tests and 3 JS tests pass.
- Collection entries only. English only, 50 words minimum.
- Not tried: Statamic 5, Eloquent driver, multisite, Replicator or Grid sets, Live Preview.

## Security

`POST <cp>/ai-detector/check`: control panel login, CSRF token, POST only, and edit rights on the entry.

## Links

[Plans](https://assetfeed.com/pricing?utm_source=statamic-plugin&utm_medium=readme) · [Privacy policy](https://assetfeed.com/privacy-policy?utm_source=statamic-plugin&utm_medium=readme) · [API keys](https://assetfeed.com/api-keys?utm_source=statamic-plugin&utm_medium=readme)

## Development

```sh
composer install && composer test
npm install && npm run build
```

MIT licence.
