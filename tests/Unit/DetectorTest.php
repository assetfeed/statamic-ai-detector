<?php

use AssetFeed\StatamicAiDetector\Detector;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const ANSWER = ['status' => 'ok', 'words' => 60, 'ai_fraction' => 0.5, 'windows' => []];

it('sends the text with the key and a User-Agent that names only the addon', function () {
    Http::fake(['*' => Http::response(['success' => true, 'data' => ANSWER])]);

    [$status, $body] = (new Detector)->check("  Some text.  ");

    expect($status)->toBe(200)->and($body)->toBe(['success' => true, 'data' => ANSWER]);
    Http::assertSent(fn (Request $r) => $r->url() === 'https://api.example.test/checks'
        && $r->method() === 'POST'
        && $r->hasHeader('X-Api-Token', 'test-key-123')
        && str_starts_with($r->header('User-Agent')[0], 'AI-Detector-by-AssetFeed-Statamic/')
        && $r->data() === ['text' => 'Some text.']);
});

it('passes a too_short answer through', function () {
    Http::fake(['*' => Http::response(['success' => true, 'data' => ['status' => 'too_short']])]);

    expect((new Detector)->check('Few words.'))->toBe([200, ['success' => true, 'data' => ['status' => 'too_short']]]);
});

it('maps API errors to messages without the key', function (int $api, int $ours) {
    Http::fake(['*' => Http::response(['success' => false, 'error' => ['message' => 'raw upstream text']], $api)]);

    [$status, $body] = (new Detector)->check('Some text.');

    expect($status)->toBe($ours)
        ->and($body['success'])->toBeFalse()
        ->and(json_encode($body))->not->toContain('test-key-123')->not->toContain('raw upstream');
})->with([[401, 502], [402, 402], [429, 429], [503, 503], [500, 502], [422, 502]]);

it('reports an unreachable API', function () {
    Http::fake(fn () => throw new ConnectionException('down'));

    expect((new Detector)->check('Some text.')[0])->toBe(502);
});

it('does not call the API for an empty text, a missing key or a too long text', function () {
    Http::fake();

    expect((new Detector)->check('  '))->toBe([200, ['success' => true, 'data' => ['status' => 'too_short']]]);
    expect((new Detector)->check(str_repeat('a', 200001))[0])->toBe(413);

    config(['statamic-ai-detector.api_key' => '']);
    expect((new Detector)->check('Some text.')[0])->toBe(400);

    Http::assertNothingSent();
});

it('accepts plain http only for localhost', function () {
    Http::fake(['*' => Http::response(['success' => true, 'data' => ANSWER])]);

    config(['statamic-ai-detector.endpoint' => 'http://api.example.test/checks']);
    expect((new Detector)->check('Some text.')[0])->toBe(500);

    config(['statamic-ai-detector.endpoint' => 'http://127.0.0.1:8792/checks']);
    expect((new Detector)->check('Some text.')[0])->toBe(200);
});
