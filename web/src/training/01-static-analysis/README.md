# Exercise 01 — TypeScript half

Two compiler-caught bugs (an implicit `any`, a wrong-type call) and one
deliberately _uncatchable_ explicit-`any` leak live in `priceReport.ts`.
The `tsconfig.json` here exists so the exercise runner can point `vue-tsc`
at just this directory:

```sh
pnpm run exercise -- N=01        # runs both halves
# or only this half:
npx vue-tsc -p src/training/01-static-analysis --noEmit
```

The full walkthrough (both halves, expected output, step-by-step fix) is
in [`server/app/Training/01StaticAnalysis/README.md`](../../../../server/app/Training/01StaticAnalysis/README.md).
