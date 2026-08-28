# web: the Vue 3 SPA

Vue 3 with `<script setup>`, Vite, Tailwind v4, TanStack Table and Query.
Runs in the `web` container; `make up` at the repo root starts it along with
everything else. The root [README](../README.md) is the way in.

## Layout

```
src/api/         The HTTP client and the types the API promises
src/components/  The table and feed
src/trials/      Trial material. Throwaway. 00-typescript is the case for TS
src/trials/    Exercise material. Throwaway
```

## About the TypeScript

Types here are concentrated at the API boundary, in `src/api/client.ts`, and
thin to nothing everywhere else. Components are ordinary Vue: most carry no
annotations at all, and the two test suites carry none.

`src/trials/00-typescript/` makes the case for the tool the way the rest of this stack
makes its cases: three pairs of the same function, written once each way, where
the JavaScript version ships a real bug the TypeScript version cannot express.
Ten minutes, and it is the argument rather than a tutorial.

## Commands

Everything runs in the container. From the repo root:

```sh
make check-ui                                  # Prettier, ESLint, vue-tsc, Fallow, Vitest
make fix                                       # apply every auto-fix
docker compose exec web pnpm exec vitest       # watch mode while you work
```
