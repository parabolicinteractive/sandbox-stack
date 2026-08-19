<!--
  EXERCISE 03 (frontend half) — the most recognizable non-DRY smell in
  modern UI work: the same twelve-class Tailwind string pasted into every
  component that wants "the button".

  Compare with CancelOrderButton.vue and ReorderWidgetButton.vue: only the
  label differs. When design changes the brand color or the focus ring,
  someone greps for bg-indigo-600 and hopes. jscpd flags all three — run
  `pnpm run exercise -- N=03`.

  THE FIX IS NOT @apply. Reaching for @apply turns the utility classes back
  into the CSS you were escaping (Tailwind's own docs say so). The fix is
  component extraction: one <BaseButton> owning the string, three one-line
  usages. Walkthrough: api/app/Training/03NonDry/README.md, step 4.
-->
<script setup lang="ts">
defineProps<{ disabled?: boolean }>()

const emit = defineEmits<{ submit: [] }>()
</script>

<template>
  <button
    type="button"
    :disabled="disabled"
    class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 disabled:opacity-50"
    @click="emit('submit')"
  >
    Submit order
  </button>
</template>
