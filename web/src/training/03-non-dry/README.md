# Exercise 03 — frontend half

Three button components sharing one pasted twelve-class Tailwind string —
the most recognizable non-DRY smell in modern UI work. jscpd flags them:

```sh
pnpm run exercise -- N=03        # runs jscpd over both stacks + the PHP safety net
```

The fix is component extraction (`BaseButton.vue` + slot), **not**
`@apply` — the full walkthrough, including why, is in
[`server/app/Training/03NonDry/README.md`](../../../../server/app/Training/03NonDry/README.md).
