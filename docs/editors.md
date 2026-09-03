# Editor setup

House style: **every file explicitly imports everything it uses** (yes, even
same-namespace PHP classes: `server/pint.json` disables `no_unused_imports` so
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

For PHP on save, `bin/pint.sh` is the shared piece, and every editor gets the
same one line of setup: point its Pint setting at that file instead of at
`vendor/bin/pint`.

```sh
bin/pint.sh --test server/app     # behaves like the real binary
bin/pint.sh some/file.php         # fixes in place
```

It takes the arguments a real Pint would, runs the real one in the app
container, and passes the exit code back. Editors already know how to drive a
Pint binary, so each one uses its own native Pint support rather than a generic
formatter plugin, and none of them needs Docker settings of its own.

What the script cannot supply is the on-save trigger itself. PhpStorm has one
built in. VS Code and Sublime do not, and each needs a single plugin, named in
its section below. That is a convenience rather than the guarantee: the
pre-commit hook runs Pint on staged PHP and refuses the commit, so nothing
unformatted reaches the repository whether or not anyone installs anything.

The translation it performs is the reason it exists. An editor knows only host
paths, and `/Users/you/.../server/app/Foo.php` names nothing inside the
container, where that file lives at `/var/www/server/app/Foo.php`. Handed a
host path unmapped, Pint reports it cannot find the file.

The stack has to be up, same as `pnpm run fix`.

## VS Code / Cursor: zero setup

`.vscode/settings.json` and `.editorconfig` are committed. Install the
recommended extensions when prompted (`.vscode/extensions.json`). You get:
Prettier + Tailwind class sorting on save, ESLint fixes (including
unused-import deletion, one canonical import order via simple-import-sort,
and missing TS imports added on save via `source.addMissingImports`),
Intelephense adds PHP `use` lines as you autocomplete; for a file full of
bare names, run the PHP Namespace Resolver command "Import All Classes".

PHP formats on save with Pint. Install the Laravel Pint extension; the
settings pointing it at `bin/pint.sh` are committed, so that install is the
only step. A save costs roughly a third of a second.

Intelephense's own PHP formatter is off in the same settings file. It formats
braces PER where Pint's preset is Laravel, so both on they undo each other on
alternate saves.

`editor.defaultFormatter` names Pint for PHP. Any PHP extension may register a
formatter, and given more than one candidate the editor formats nothing rather
than choosing.

## PhpStorm

Nothing to install: Pint support is bundled with the IDE.

1. **Settings → Tools → Actions on Save**: enable *Reformat code* and
   *Run eslint --fix* for JS/TS/Vue (that also sorts imports and drops
   unused ones: same rules as every other editor). PHP auto-import on
   completion is native. Under **Editor → Code Style → PHP → Imports**:
   sort `use` alphabetically ON, but leave anything that REMOVES imports
   OFF: the house style keeps every explicit import, and Pint owns the
   final sort anyway.
2. **Prettier**: Settings → Languages & Frameworks → JavaScript → Prettier →
   automatic, `web/node_modules/prettier`, run on save.
3. **Pint**: Settings → PHP → Quality Tools → Laravel Pint. Set the executable
   to `bin/pint.sh` and *Path to pint.json* to `server/pint.json`. Leave the
   interpreter local: `bin/pint.sh` reaches the container itself, so no Docker
   Compose interpreter is needed here.
4. **Pint as the formatter**: Settings → PHP → Quality Tools, then select
   Laravel Pint under *External Formatters*. Step 3 alone only highlights
   style issues; this is the step that lets Pint rewrite the file, and
   without it *Reformat code* on save does nothing about style. Registering
   it here turns off PhpStorm's own PHP formatter, which is the intent:
   Pint owns PHP style everywhere else in this repo too. Reformat code on
   save from step 1 then runs Pint.
5. **EditorConfig** support is built in; nothing to do.

## Sublime Text

1. Packages: `EditorConfig`, `LSP`, `LSP-intelephense`, `LSP-eslint`,
   `JsPrettier` (point it at `web/node_modules/prettier`, format on save).
2. PHP formatting: install a formatter package that runs an external command
   on the current file and point it at `bin/pint.sh`, with format-on-save
   enabled. `Format` and `sublime-format` both take a command and both carry a
   format-on-save setting.
3. Prefer no extra package: bind a build system to `pnpm run fix` instead,
   which formats the whole tree rather than the open file:
   `{ "shell_cmd": "cd $folder && pnpm run fix" }`
4. The pre-commit hook is the backstop either way: nothing unformatted
   reaches a commit.
