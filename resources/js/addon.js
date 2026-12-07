import { AiDetector } from './vendor/tiptap-ai-detector.js'
import { context, makeRequest } from './request.js'

const BUTTON = 'ai_check'
const ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.9 4.6L18.5 9l-4.6 1.4L12 15l-1.9-4.6L5.5 9l4.6-1.4z"/><path d="M18 15l.8 2.2L21 18l-2.2.8L18 21l-.8-2.2L15 18l2.2-.8z"/></svg>'

if (typeof Statamic !== 'undefined') {
    Statamic.booting(() => {
        const config = (key) => Statamic.$config.get(key)
        const request = makeRequest({ url: () => `${config('cpRoot')}/ai-detector/check`, token: () => config('csrfToken'), where: context })

        // The extension is added only to Bard fields that have the button in their toolbar.
        Statamic.$bard.addExtension(({ bard, tiptap }) => {
            if (!bard?.config?.buttons?.includes(BUTTON)) {
                return []
            }

            const { config: spec, options } = AiDetector.configure({ request: (o) => request(o) })

            return tiptap.core.Extension.create(spec).configure(options)
        })

        Statamic.$bard.buttons((buttons, button) =>
            button({
                name: BUTTON,
                text: 'Check for AI writing',
                html: ICON,
                command: (editor) => editor.commands.checkAiWriting(),
            }),
        )
    })
}
