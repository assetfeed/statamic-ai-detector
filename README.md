# AI detector for Statamic

A Statamic addon that adds a **Check for AI writing** button to the Bard toolbar. Press it and the text of the field goes to the [AssetFeed AI content detector](https://assetfeed.com/ai-content-detector?utm_source=statamic-ai-detector&utm_medium=readme). The answer comes back as marks beside the passages:

- an orange bar for likely AI, amber for unsure, green for likely human;
- a tint behind the passages the detector is most sure about, and a card with the verdict, word count and score on hover;
- a bar under the field with the share of AI text, a Recheck button and a switch between highlights, side bars only and no marks.

The marks are drawn in a layer beside the editor, not in the document. A check never changes the entry, its revisions or Bard's undo history. If you edit the text after a check, the marks go and the bar asks for a recheck.

## Install

```bash
composer require assetfeed/statamic-ai-detector
```

Add your key to `.env` (get one at [assetfeed.com/api-keys](https://assetfeed.com/api-keys?utm_source=statamic-ai-detector&utm_medium=readme)):

```
ASSETFEED_API_KEY=your-key
```

Add `ai_check` to the `buttons` of a Bard field, in the blueprint or in the field settings of the control panel:

```yaml
-
  handle: body
  field:
    type: bard
    buttons: [h2, h3, bold, italic, link, ai_check]
```

Bard fields without `ai_check` are not touched. Needs Statamic 6 (PHP 8.2+).

## Settings

Publish the config with `php artisan vendor:publish --tag=statamic-ai-detector-config`.

| Key | Default | |
|---|---|---|
| `api_key` | `env('ASSETFEED_API_KEY')` | Stays on the server |
| `endpoint` | `https://api.assetfeed.com/api/v1/ai-detector/checks` | https only; `http://localhost` is allowed for a test server (`ASSETFEED_AI_DETECTOR_ENDPOINT`) |
| `timeout` | `60` | Seconds |
| `max_chars` | `200000` | Longer texts are not sent |

Checks spend credits on an AssetFeed account: free accounts include 100 credits per month, a check costs 1 credit per 100 words ([plans](https://assetfeed.com/pricing?utm_source=statamic-ai-detector&utm_medium=readme)). English text only, from about 50 words. The score is an estimate, not proof of how a text was written.

## How the check is protected

The browser posts the text to `POST <cp>/ai-detector/check`, a control panel route. Only the server talks to AssetFeed, with the key and a User-Agent of `AI-Detector-by-AssetFeed-Statamic/<version>` (no site address). The route:

- is behind the control panel login (401 without one);
- requires the CSRF token in `X-CSRF-TOKEN` (419 without it or with a wrong one; this is checked in the route itself, because Laravel 13 lets same-origin browser requests through without a token);
- accepts POST only;
- checks that the user may edit the entry (`edit {collection} entries`, and `edit other authors ...` for other authors' entries), or `create {collection} entries` for an unsaved one (403 otherwise).

The browser tells the route which entry the text is from (read from the editor URL, `/cp/collections/{collection}/entries/{id}`), so the button works in collection entries only, not in Bard fields of globals, navigation or taxonomy terms.

## Tested

- `composer test` (Pest, Orchestra Testbench through Statamic's `AddonTestCase`, `Http::fake`): 21 tests for the client (key, User-Agent, error mapping, https rule) and the route (login, permissions, CSRF, POST only, input, error mapping). `npm test`: 3 tests for the browser request code.
- Live, in Chrome, on a fresh Statamic 6.44.2 (Laravel 13.45.0, flat files, Pro trial mode, PHP 8.4.27, `artisan serve`) with a Bard field in a collection: the button in the toolbar and the bar under the field for a user who can edit; a check against a local stand-in server returning a recorded answer showed the share, marks and hover card, and the stand-in saw the JSON body and `X-Api-Token`; the entry file and the revisions folder were unchanged; the editor HTML was unchanged; the key was not in the page or any response; the route refused no login, a user with only view rights, a missing or wrong token, and GET. One check against the live API returned a share and marks.
- Not checked: Statamic 5 (Vue 2 control panel), a database-backed (Eloquent) driver, multisite, other browsers, Bard inside Replicator or Grid sets, entries edited by a user with `edit other authors` only, Live Preview, a real check with an invalid key or without credits in the browser (mapped in tests only).

## Privacy

Text is sent only when someone presses the button. Checks made with an API key are not saved to a check history (see the [privacy policy](https://assetfeed.com/privacy-policy?utm_source=statamic-ai-detector&utm_medium=readme)). The addon stores nothing.

## Development

```bash
composer install && composer test
npm install && npm run build   # bundles resources/js into resources/dist/js/addon.js (committed)
```

`resources/js/vendor/tiptap-ai-detector.js` is the built Tiptap extension of [assetfeed/ai-detector-plugins](https://github.com/assetfeed/ai-detector-plugins) (`packages/tiptap`). Bard supplies its own Tiptap, so the build swaps `@tiptap/core` for a small shim and the extension is created with Bard's `Extension` when an editor starts.

## Licence

MIT.
