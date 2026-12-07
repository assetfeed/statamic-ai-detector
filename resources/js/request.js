/** Where the text comes from, read from the entry editor's URL: /cp/collections/{handle}/entries/{id|create}. */
export function context(path = location.pathname) {
    const m = path.match(/\/collections\/([^/]+)\/entries\/([^/]+)/)

    return m ? { collection: m[1], entry: m[2] === 'create' ? '' : m[2] } : null
}

/** The check as a POST to the control panel route, with the CP's session and CSRF token. Resolves with the API's data object. */
export function makeRequest({ url, token, where, fetchFn = fetch }) {
    return async ({ text }) => {
        const found = where()

        if (!found) {
            throw Object.assign(new Error('Open an entry to check its text.'), { status: 0 })
        }

        let response

        try {
            response = await fetchFn(url(), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token() },
                body: JSON.stringify({ text, ...found }),
            })
        } catch (e) {
            throw Object.assign(new Error('Could not reach the AI detector.'), { status: 0 })
        }

        const body = await response.json().catch(() => null)

        if (!response.ok || !body?.success) {
            throw Object.assign(new Error(body?.error?.message || body?.message || ''), { status: response.status })
        }

        return body.data
    }
}
