// vitest/config re-exports vite's defineConfig with the `test` key typed
import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vitest/config'

// ── Running behind a reverse proxy (Traefik et al) ───────────────────────
//
// Everything below is env-driven so a hostname can land WITHOUT editing this
// file. Set these on the `web` service in compose.yaml once the domain exists:
//
//   VITE_ALLOWED_HOSTS=boilerplate.test        (comma-separated for several)
//   VITE_HMR_HOST=boilerplate.test             (what the BROWSER connects to)
//   VITE_HMR_PROTOCOL=ws                       (wss if the proxy serves TLS)
//   VITE_HMR_CLIENT_PORT=80                    (443 for TLS — the PROXY's port)
//
// Why each one matters:
//
// * allowedHosts — Vite rejects requests whose Host header it does not
//   recognise ("Blocked request. This host is not allowed."), a deliberate
//   security default since 5.4.12. A proxy forwards the real hostname, so a
//   new domain must be listed or the app is simply blank. Left unset here,
//   which keeps Vite's default (localhost already permitted).
//
// * hmr.host / clientPort / protocol — the HMR websocket URL is built for the
//   BROWSER, not the server. Behind a proxy the browser has to reach the
//   proxy's hostname and port (80/443), not Vite's 5173 — otherwise the page
//   loads fine and then silently never hot-reloads. That symptom reads like a
//   proxy bug and is not one.
const allowedHosts = process.env.VITE_ALLOWED_HOSTS?.split(',')
    .map((host) => host.trim())
    .filter(Boolean)

export default defineConfig({
    plugins: [vue(), tailwindcss()],
    server: {
        host: true,
        ...(allowedHosts?.length ? { allowedHosts } : {}),
        hmr: {
            host: process.env.VITE_HMR_HOST || undefined,
            protocol: process.env.VITE_HMR_PROTOCOL || undefined,
            clientPort: process.env.VITE_HMR_CLIENT_PORT
                ? Number(process.env.VITE_HMR_CLIENT_PORT)
                : undefined,
        },
        // Only consulted when a browser hits Vite DIRECTLY on :5173. Through the
        // bundle, nginx (the `proxy` service) routes /api to php-fpm itself and
        // never uses this. Points at `proxy` because `web` is now this very
        // service — it said 'http://web' until the api/ui rename made that a
        // loopback into itself.
        proxy: { '/api': 'http://proxy' },
    },
    test: {
        environment: 'jsdom',
        globals: true,
    },
})
