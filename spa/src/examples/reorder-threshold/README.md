# reorder-threshold — compile-error demo vs. silent NaN

Same `reorderQuantity()` + `quantityFromForm()` twice. The JS file reads
`form.bufer` (typo for `buffer`). In JS a missing property is just `undefined`,
so the math becomes `10 - 3 + undefined === NaN` — no throw, no log, a purchase
order for "NaN widgets".

**The exact errors TS raises that JS ships:**

```
error TS2551: Property 'bufer' does not exist on type 'ReorderForm'.
Did you mean 'buffer'?
```

and, if you skip the `Number()` conversions and pass form strings straight in:

```
error TS2345: Argument of type 'string' is not assignable to parameter of type 'number'.
```

The second one is the deeper lesson: form inputs are always strings, and TS
forces the string→number conversion to happen _once, at the boundary_, instead
of leaking coercion rules (`'10' - 3` is 7, but `7 + '5'` is `'75'`) through
the whole codebase.
