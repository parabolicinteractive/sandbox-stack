// vitest/config re-exports vite's defineConfig with the `test` key typed
import { defineConfig } from 'vitest/config'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig({
    plugins: [vue(), tailwindcss()],
    server: {
        // In Docker the `web` nginx proxies to us; server calls go back through it.
        proxy: { '/api': 'http://web' },
    },
    test: {
        environment: 'jsdom',
        globals: true,
    },
})
