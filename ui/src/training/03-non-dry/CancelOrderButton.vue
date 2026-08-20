<!--
  EXERCISE 03, clone two of three — relabeled paste, still indigo.
  @FIXME import BaseButton from './BaseButton.vue', then swap the whole
  <button> element for:
  <BaseButton :disabled="disabled" :busy="busy" @press="emit('cancel')">Cancel order</BaseButton>
-->
<script setup lang="ts">
defineProps<{ disabled?: boolean; busy?: boolean }>()

const emit = defineEmits<{ cancel: [] }>()
</script>

<template>
    <button
        type="button"
        :disabled="disabled"
        class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 disabled:opacity-50"
        @click="emit('cancel')"
    >
        <span
            v-if="busy"
            class="mr-2 inline-block h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"
            aria-hidden="true"
        ></span>
        Cancel order
    </button>
</template>
