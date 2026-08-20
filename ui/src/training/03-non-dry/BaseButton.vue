<!--
  The extraction target — ALREADY EXISTS so the exercise stays simple.
  One component owns the twelve-class string AND the busy spinner; the
  three pasted buttons each become a one-element usage of this.
-->
<script setup lang="ts">
defineProps<{ disabled?: boolean; busy?: boolean }>()
const emit = defineEmits<{ press: [] }>()
</script>

<template>
    <button
        type="button"
        :disabled="disabled"
        class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 disabled:opacity-50"
        @click="emit('press')"
    >
        <span
            v-if="busy"
            class="mr-2 inline-block h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"
            aria-hidden="true"
        ></span>
        <slot />
    </button>
</template>
