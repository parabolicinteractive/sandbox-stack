<!--
  EXERCISE 03, clone three of three. Same story, third file. By now the
  twelve-class string is "the way buttons look here" — which is exactly
  what a design system is, except this one lives in three places and can
  drift in all of them independently.

  FIX: same as the other clones — one shared <BaseButton> owning the class
  string, this file becomes a one-line usage. NOT @apply. README.md step 4.
-->
<script setup lang="ts">
defineProps<{ disabled?: boolean }>()

const emit = defineEmits<{ reorder: [] }>()
</script>

<template>
  <button
    type="button"
    :disabled="disabled"
    class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 disabled:opacity-50"
    @click="emit('reorder')"
  >
    Reorder widget
  </button>
</template>
