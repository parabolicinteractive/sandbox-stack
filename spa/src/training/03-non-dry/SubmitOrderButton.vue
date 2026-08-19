<!--
  EXERCISE 03, clone one of three — the pasted original.
  @FIXME import BaseButton from './BaseButton.vue', then swap the whole
  <button> element for:
  <BaseButton :disabled="disabled" :busy="busy" @press="emit('submit')">Submit order</BaseButton>
-->
<script setup lang="ts">
import BaseButton from './BaseButton.vue'

defineProps<{ disabled?: boolean; busy?: boolean }>()

const emit = defineEmits<{ submit: [] }>()
</script>

<template>
    <BaseButton :disabled="disabled" :busy="busy" @press="emit('submit')"
        >Submit order</BaseButton
    >
</template>
