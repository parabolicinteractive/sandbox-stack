<!--
  EXERCISE 03, clone two of three — relabeled paste, still indigo.
  @FIXME import BaseButton from './BaseButton.vue', then swap the whole
  <button> element for:
  <BaseButton :disabled="disabled" :busy="busy" @press="emit('cancel')">Cancel order</BaseButton>
-->
<script setup lang="ts">
import BaseButton from './BaseButton.vue'

defineProps<{ disabled?: boolean; busy?: boolean }>()

const emit = defineEmits<{ cancel: [] }>()
</script>

<template>
    <BaseButton :disabled="disabled" :busy="busy" @press="emit('cancel')"
        >Cancel order</BaseButton
    >
</template>
