# order-status — discriminated union vs. stringly-typed

Same `nextAction()` twice. The JS file ships a real bug: its `case 'canceled':`
(one _l_) never matches the API's `'cancelled'`, so every cancelled order falls
through to `undefined` — silently.

**The exact errors TS raises that JS ships:**

- Typo a case: `error TS2678: Type '"canceled"' is not comparable to type 'OrderStatus'.`
- Add a new status to the union without handling it: `error TS2322: Type 'string' is not assignable to type 'never'.` (via the `never` exhaustiveness check in `default`)

Both fire in the editor and in `vue-tsc`, before anything runs. The JS version
fails at runtime only — and quietly, because returning `undefined` is legal.
