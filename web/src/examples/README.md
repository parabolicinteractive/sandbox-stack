# Trial 00: TypeScript, on trial

Like every tool in this stack, TypeScript has to argue for itself. Here is its
case, in three pairs of files.

Each pair is the **same function written twice**, once in JavaScript and once
in TypeScript. In every pair the JavaScript version ships a real bug, of a kind
that reviews miss and tests often miss, and the TypeScript version cannot
express that bug at all.

Read them in this order. Each adds one idea to the one before it. Ten minutes
for all three, and the verdict is yours.

|     | Pair                 | The bug JavaScript ships                                                                       | What TypeScript spends to stop it |
| --- | -------------------- | ---------------------------------------------------------------------------------------------- | --------------------------------- |
| 1   | `reorder-threshold/` | A typo makes the math `NaN`, and a purchase order goes out for "NaN widgets"                   | Labels on parameters              |
| 2   | `api-response/`      | Reads `meta.lastPage`, gets `undefined`, and the Next button silently never appears            | One shape, declared once, reused  |
| 3   | `order-status/`      | A case reads `'canceled'`, the API says `'cancelled'`, and cancelled orders quietly do nothing | A fixed set of allowed values     |

Open the `.js` and `.ts` in each directory side by side. Every directory README
names the exact compiler error, and in all three the compiler suggests the fix
by name rather than just refusing.

## The whole idea, in two lines

Where JavaScript says

```js
function reorderQuantity(onHand, reorderAt, buffer) {
```

TypeScript says the same thing and names what those are:

```ts
function reorderQuantity(onHand: number, reorderAt: number, buffer: number): number {
```

That is the bulk of it. Bodies are identical, runtime behaviour is identical,
and the labels are erased before a browser ever sees the code. They exist so a
tool can read the intent and say when a caller disagrees with it, which is the
same argument Pint makes about formatting and Larastan makes about PHP.

The third pair uses one idea beyond labels. It is marked optional in the file,
and nothing else here depends on it.

## The counter-argument, stated fairly

The labels are real work, and they are work with no runtime payoff. On a small
surface that never changes, they cost more than they return. The case for them
gets stronger as the number of call sites grows, as the number of people
touching those call sites grows, and as the gap widens between writing a line
and finding out it was wrong.

That tradeoff is the thing worth arguing about after reading these. Exercise 01
puts the same question to a compiler on both stacks at once.
