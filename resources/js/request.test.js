import { test } from 'node:test'
import assert from 'node:assert/strict'
import { context, makeRequest } from './request.js'

test('context reads the collection and entry from the editor URL', () => {
    assert.deepEqual(context('/cp/collections/pages/entries/abc-1/'), { collection: 'pages', entry: 'abc-1' })
    assert.deepEqual(context('/cp/collections/pages/entries/create/en'), { collection: 'pages', entry: '' })
    assert.equal(context('/cp/globals/seo'), null)
})

const make = (fetchFn, where = () => ({ collection: 'pages', entry: 'e1' })) =>
    makeRequest({ url: () => '/cp/ai-detector/check', token: () => 'tok', where, fetchFn })

test('posts JSON with the CSRF token and no API key', async () => {
    let seen
    const run = make(async (url, init) => {
        seen = { url, init }
        return { ok: true, json: async () => ({ success: true, data: { status: 'ok' } }) }
    })

    assert.deepEqual(await run({ text: 'hello' }), { status: 'ok' })
    assert.equal(seen.url, '/cp/ai-detector/check')
    assert.equal(seen.init.method, 'POST')
    assert.equal(seen.init.headers['X-CSRF-TOKEN'], 'tok')
    assert.deepEqual(JSON.parse(seen.init.body), { text: 'hello', collection: 'pages', entry: 'e1' })
    assert.ok(!JSON.stringify(seen.init).includes('X-Api-Token'))
})

test('maps failures to errors with the HTTP status', async () => {
    const run = make(async () => ({ ok: false, status: 402, json: async () => ({ success: false, error: { message: 'No credits' } }) }))

    await assert.rejects(run({ text: 'x' }), (e) => e.status === 402 && e.message === 'No credits')
    await assert.rejects(make(async () => { throw new Error('offline') })({ text: 'x' }), (e) => e.status === 0)
    await assert.rejects(make(async () => ({}), () => null)({ text: 'x' }), /Open an entry/)
})
