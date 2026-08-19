<!--
  EXERCISE 03, clone three of three — the drift waiting to happen.
  @FIXME import BaseButton from './BaseButton.vue', then swap the whole
  <button> element for:
  <BaseButton :disabled="disabled" :busy="busy" @press="emit('reorder')">Reorder widget</BaseButton>
-->
<script setup lang="ts">
import BaseButton from './BaseButton.vue'

defineProps<{ disabled?: boolean; busy?: boolean }>()

const emit = defineEmits<{ reorder: [] }>()
</script>

<template>
    <BaseButton :disabled="disabled" :busy="busy" @press="emit('reorder')"
        >Reorder widget</BaseButton
    >
</template>
