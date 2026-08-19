<!--
  EXERCISE 03, clone two of three. Pasted from SubmitOrderButton.vue and
  relabeled. Note it is still indigo — a cancel action probably should not
  be, but restyling means touching the string in every copy, so nobody has.
  That design smell is a SYMPTOM of the duplication, not a separate bug.
-->
<script setup lang="ts">
defineProps<{ disabled?: boolean }>()

const emit = defineEmits<{ cancel: [] }>()
</script>

<template>
  <button
    type="button"
    :disabled="disabled"
    class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 disabled:opacity-50"
    @click="emit('cancel')"
  >
    Cancel order
  </button>
</template>
