<!--
  EXERCISE 03, clone one of three — the pasted original.
  @FIXME import BaseButton from './BaseButton.vue', then swap the whole
  <button> element for:
  <BaseButton :disabled="disabled" :busy="busy" @press="emit('submit')">Submit order</BaseButton>
-->
<script setup lang="ts">
defineProps<{ disabled?: boolean; busy?: boolean }>()

const emit = defineEmits<{ submit: [] }>()
</script>

<template>
    <button
        type="button"
        :disabled="disabled"
        class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 disabled:opacity-50"
        @click="emit('submit')"
    >
        <span
            v-if="busy"
            class="mr-2 inline-block h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"
            aria-hidden="true"
        ></span>
        Submit order
    </button>
</template>
