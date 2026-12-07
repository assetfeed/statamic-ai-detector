<?php

use Illuminate\Support\Facades\Http;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Role;
use Statamic\Facades\User;

const URL_PATH = '/cp/ai-detector/check';
const TOKEN = 'csrf-token-for-tests';

beforeEach(function () {
    Http::fake(['*' => Http::response(['success' => true, 'data' => ['status' => 'ok', 'words' => 60, 'ai_fraction' => 0.2, 'windows' => []]])]);

    Collection::make('articles')->save();
    Collection::make('news')->save();
    Entry::make()->id('a1')->collection('articles')->slug('a1')->data(['title' => 'A'])->save();
    Entry::make()->id('n1')->collection('news')->slug('n1')->data(['title' => 'N'])->save();
});

function userWith(array $permissions)
{
    $role = Role::make('r'.uniqid())->permissions($permissions);
    $role->save();

    return tap(User::make()->email(uniqid().'@example.test')->assignRole($role))->save();
}

function check(array $body = [], string $token = TOKEN, array $headers = [])
{
    $payload = array_merge(['text' => 'Some words to check.', 'collection' => 'articles', 'entry' => 'a1'], $body);

    return test()->withSession(['_token' => TOKEN])->postJson(URL_PATH, $payload, array_merge($token === '' ? [] : ['X-CSRF-TOKEN' => $token], $headers));
}

it('lets a user who can edit the entry run a check', function () {
    test()->actingAs(userWith(['access cp', 'edit articles entries']));

    check()->assertOk()->assertJsonPath('data.status', 'ok');
    Http::assertSentCount(1);
});

it('lets a user who can create entries check an unsaved one', function () {
    test()->actingAs(userWith(['access cp', 'create articles entries']));

    check(['entry' => ''])->assertOk();
    check(['entry' => '', 'collection' => 'news'])->assertForbidden();
});

it('refuses a visitor who is not logged in', function () {
    check()->assertUnauthorized();
    Http::assertNothingSent();
});

it('refuses a user without edit rights and does not call the API', function () {
    test()->actingAs(userWith(['access cp', 'view articles entries']));

    check()->assertForbidden();
    Http::assertNothingSent();
});

it('refuses a user who can edit another collection, and an entry that is not in the collection', function () {
    test()->actingAs(userWith(['access cp', 'edit news entries']));

    check()->assertForbidden();
    check(['collection' => 'news', 'entry' => 'a1'])->assertNotFound();
    Http::assertNothingSent();
});

it('refuses a user without access to the control panel', function () {
    test()->actingAs(userWith(['edit articles entries']));

    check()->assertForbidden();
    Http::assertNothingSent();
});

it('refuses a missing or wrong CSRF token', function () {
    test()->actingAs(userWith(['access cp', 'edit articles entries']));

    check([], '')->assertStatus(419);
    check([], 'wrong-token')->assertStatus(419);
    check([], TOKEN, ['Sec-Fetch-Site' => 'same-origin'])->assertOk();
    Http::assertSentCount(1);
});

it('is POST only', function () {
    test()->actingAs(userWith(['access cp', 'edit articles entries']));

    foreach (['get', 'put', 'patch', 'delete'] as $method) {
        expect(test()->withSession(['_token' => TOKEN])->{$method}(URL_PATH, [], ['X-CSRF-TOKEN' => TOKEN])->status())->toBeIn([404, 405]);
    }
    Http::assertNothingSent();
});

it('validates the input', function () {
    test()->actingAs(userWith(['access cp', 'edit articles entries']));

    check(['text' => ''])->assertStatus(422);
    check(['text' => ['a']])->assertStatus(422);
    check(['collection' => 'missing'])->assertNotFound();
    Http::assertNothingSent();
});

it('maps API failures and never returns the key', function () {
    test()->actingAs(userWith(['access cp', 'edit articles entries']));
    Http::swap(new Illuminate\Http\Client\Factory); // the first fake in beforeEach would win otherwise
    Http::fake(['*' => Http::response(['success' => false], 401)]);

    $response = check()->assertStatus(502);

    expect($response->getContent())->not->toContain('test-key-123');

    Http::swap(new Illuminate\Http\Client\Factory);
    Http::fake(['*' => Http::response([], 402)]);
    check()->assertStatus(402);
});
