<?php

return [
    // Your AssetFeed API key. It stays on the server and is never sent to the browser.
    'api_key' => env('ASSETFEED_API_KEY'),

    // https only; plain http is accepted for localhost, to point the addon at a test server.
    'endpoint' => env('ASSETFEED_AI_DETECTOR_ENDPOINT', 'https://api.assetfeed.com/api/v1/ai-detector/checks'),

    'timeout' => 60,

    // The longest text one check may carry, in characters.
    'max_chars' => 200000,
];
