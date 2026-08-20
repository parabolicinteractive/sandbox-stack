# server-response — typed Paginated&lt;T&gt; vs. undefined-property landmines

Same `pagesRemaining()` twice. The JS file reads `meta.lastPage` where the API
sends `meta.last_page`. That read is `undefined`, the subtraction is `NaN`, and
`NaN` never throws — it renders as "NaN" in the footer, and every comparison
against it is `false`, so the Next button just never appears.

**The exact error TS raises that JS ships:**

```
error TS2551: Property 'lastPage' does not exist on type
'{ current_page: number; last_page: number; per_page: number; total: number; }'.
Did you mean 'last_page'?
```

Note the compiler _suggests the fix_. The generic is the point: write
`Paginated<T>` once (the real one is in `src/api/client.ts`) and every
endpoint's `data`, `meta`, and element type are checked at every call site.
