// Stands in for "@tiptap/core" at build time. Bard hands the real Tiptap to addExtension() when an editor is made,
// so the vendored extension is only described here and built with the real Extension later (see addon.js).
export const Extension = {
    create: (config) => ({
        config,
        options: {},
        configure(options) {
            return { ...this, options: { ...this.options, ...options } }
        },
    }),
}
