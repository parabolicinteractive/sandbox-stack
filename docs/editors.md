# Editor setup

House style: **every file explicitly imports everything it uses** (yes, even
same-namespace PHP classes — `server/pint.json` disables `no_unused_imports` so
Pint never strips them). The flip side: pruning dead imports is your editor's
job, or `pnpm run fix`.

The universal command, bindable in any editor:

```sh
pnpm run fix     # Pint (writes), ESLint --fix, Prettier --write
```

All three run inside the containers that own them, so the stack has to be up.
That is deliberate: the formatter that rewrites your file is then the same
version and configuration as the one the pre-commit hook and `make check` judge
it with, rather than whatever your machine happens to have installed.

## VS Code / Cursor — zero setup

`.vscode/settings.json` and `.editorconfig` are committed. Install the
recommended extensions when prompted (`.vscode/extensions.json`). You get:
Prettier + Tailwind class sorting on save, ESLint fixes (including
unused-import deletion, one canonical import order via simple-import-sort,
and missing TS imports added on save via `source.addMissingImports`),
Intelephense adds PHP `use` lines as you autocomplete; for a file full of
bare names, run the PHP Namespace Resolver command "Import All Classes".
PHP format-on-save is off on purpose — Pint needs PHP 8.3+ and runs in the
container via the pre-commit hook and `pnpm run fix`.

## PhpStorm

1. **Settings → Tools → Actions on Save**: enable *Reformat code* and
   *Run eslint --fix* for JS/TS/Vue (that also sorts imports and drops
   unused ones — same rules as every other editor). PHP auto-import on
   completion is native. Under **Editor → Code Style → PHP → Imports**:
   sort `use` alphabetically ON, but leave anything that REMOVES imports
   OFF — the house style keeps every explicit import, and Pint owns the
   final sort anyway.
2. **Prettier**: Settings → Languages & Frameworks → JavaScript → Prettier →
   automatic, `web/node_modules/prettier`, run on save.
3. **Pint**: Settings → PHP → Quality Tools → Laravel Pint — point the PHP
   interpreter at the `sandbox-stack` Docker Compose `app` service (PhpStorm
   supports compose interpreters natively); config `server/pint.json`.
4. **EditorConfig** support is built in; nothing to do.

## Sublime Text

1. Packages: `EditorConfig`, `LSP`, `LSP-intelephense`, `LSP-eslint`,
   `JsPrettier` (point it at `web/node_modules/prettier`, format on save).
2. PHP formatting: no good Pint-on-save story on PHP 8.2 hosts — bind a
   build system to `pnpm run fix` instead:
   `{ "shell_cmd": "cd $folder && pnpm run fix" }`
3. The pre-commit hook is the backstop either way — nothing unformatted
   reaches a commit.
