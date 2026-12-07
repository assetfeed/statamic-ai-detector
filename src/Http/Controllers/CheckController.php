<?php

namespace AssetFeed\StatamicAiDetector\Http\Controllers;

use AssetFeed\StatamicAiDetector\Detector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\User;

class CheckController
{
    public function __invoke(Request $request, Detector $detector): JsonResponse
    {
        // Laravel 13 lets same-origin browser requests through without a token; a check spends credits, so the token is always required.
        $sent = (string) ($request->header('X-CSRF-TOKEN') ?? $request->input('_token'));
        abort_unless($sent !== '' && hash_equals((string) $request->session()->token(), $sent), 419, 'CSRF token mismatch.');

        $data = $request->validate([
            'text' => ['required', 'string'],
            'collection' => ['required', 'string'],
            'entry' => ['nullable', 'string'],
        ]);

        // The browser says where the text comes from; the server decides whether this user may edit it.
        $collection = Collection::findByHandle($data['collection']);
        abort_if(! $collection, 404);

        $user = User::current();

        if ($id = $data['entry'] ?? null) {
            $entry = Entry::find($id);
            abort_if(! $entry || $entry->collectionHandle() !== $collection->handle(), 404);
            abort_unless($user->can('edit', $entry), 403);
        } else {
            abort_unless($user->can("create {$collection->handle()} entries"), 403);
        }

        [$status, $body] = $detector->check($data['text']);

        return response()->json($body, $status);
    }
}
