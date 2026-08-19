# Editor setup

House style: **every file explicitly imports everything it uses** (yes, even
same-namespace PHP classes — `api/pint.json` disables `no_unused_imports` so
Pint never strips them). The flip side: pruning dead imports is your editor's
job, or `pnpm run fix`.

The universal command, bindable in any editor:

```sh
pnpm run fix     # Pint (writes), ESLint --fix, Prettier --write
```

## VS Code / Cursor — zero setup

`.vscode/settings.json` and `.editorconfig` are committed. Install the
recommended extensions when prompted (`.vscode/extensions.json`). You get:
Prettier + Tailwind class sorting on save, ESLint fixes (including
unused-import deletion) on save, Intelephense for PHP imports/completion.
PHP format-on-save is off on purpose — Pint needs PHP 8.3+ and runs in the
container via the pre-commit hook and `pnpm run fix`.

## PhpStorm

1. **Settings → Tools → Actions on Save**: enable *Reformat code* and
   *Run eslint --fix* for JS/TS/Vue. Leave *Optimize imports* OFF for PHP —
   it strips same-namespace imports, which the house style keeps.
2. **Prettier**: Settings → Languages & Frameworks → JavaScript → Prettier →
   automatic, `spa/node_modules/prettier`, run on save.
3. **Pint**: Settings → PHP → Quality Tools → Laravel Pint — point the PHP
   interpreter at the `lb-starter` Docker Compose `app` service (PhpStorm
   supports compose interpreters natively); config `api/pint.json`.
4. **EditorConfig** support is built in; nothing to do.

## Sublime Text

1. Packages: `EditorConfig`, `LSP`, `LSP-intelephense`, `LSP-eslint`,
   `JsPrettier` (point it at `spa/node_modules/prettier`, format on save).
2. PHP formatting: no good Pint-on-save story on PHP 8.2 hosts — bind a
   build system to `pnpm run fix` instead:
   `{ "shell_cmd": "cd $folder && pnpm run fix" }`
3. The pre-commit hook is the backstop either way — nothing unformatted
   reaches a commit.
