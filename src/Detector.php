<?php

namespace AssetFeed\StatamicAiDetector;

use Illuminate\Support\Facades\Http;

/** One request to the AssetFeed AI detector per check. The text is sent and forgotten: nothing is stored. */
final class Detector
{
    public const USER_AGENT = 'AI-Detector-by-AssetFeed-Statamic/0.1.0';

    /**
     * @return array{0:int,1:array} The HTTP status to answer the browser with, and a body in the API's shape:
     *                              {success, data} on success, {success: false, error: {message}} otherwise.
     */
    public function check(string $text): array
    {
        $text = trim($text);
        $key = (string) config('statamic-ai-detector.api_key');
        $endpoint = (string) config('statamic-ai-detector.endpoint');

        if ($text === '') {
            return [200, ['success' => true, 'data' => ['status' => 'too_short']]];
        }

        if (mb_strlen($text) > (int) config('statamic-ai-detector.max_chars')) {
            return $this->failure(413, 'The text is too long to check.');
        }

        if ($key === '') {
            return $this->failure(400, 'Set ASSETFEED_API_KEY in your .env file to enable the AI check.');
        }

        $parts = parse_url($endpoint);
        $local = in_array($parts['host'] ?? '', ['localhost', '127.0.0.1', '[::1]'], true);

        if (($parts['scheme'] ?? '') !== 'https' && ! (($parts['scheme'] ?? '') === 'http' && $local)) {
            return $this->failure(500, 'The AI detector endpoint must use https.');
        }

        try {
            $response = Http::withHeaders(['X-Api-Token' => $key, 'User-Agent' => self::USER_AGENT])
                ->acceptJson()
                ->withoutRedirecting() // a redirect would carry the API key to another host
                ->connectTimeout(10)
                ->timeout((int) config('statamic-ai-detector.timeout'))
                ->post($endpoint, ['text' => $text]);
        } catch (\Throwable) {
            return $this->failure(502, 'Could not reach the AI detector.');
        }

        $body = $response->json();
        $data = is_array($body) ? ($body['data'] ?? null) : null;

        if ($response->successful() && ($body['success'] ?? false) === true && is_array($data) && isset($data['status'])) {
            return [200, ['success' => true, 'data' => $data]];
        }

        return match ($response->status()) {
            401 => $this->failure(502, 'AssetFeed rejected the API key.'),
            402 => $this->failure(402, 'Not enough credits for this check.'),
            429 => $this->failure(429, 'Too many checks at once. Try again in a minute.'),
            503 => $this->failure(503, 'The detector is busy, try again in a minute.'),
            default => $this->failure(502, 'Could not reach the AI detector.'),
        };
    }

    private function failure(int $status, string $message): array
    {
        return [$status, ['success' => false, 'error' => ['message' => $message]]];
    }
}
