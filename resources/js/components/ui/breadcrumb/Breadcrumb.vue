<script lang="ts" setup>
import type { HTMLAttributes } from 'vue'

const props = withDefaults(defineProps<{
  class?: HTMLAttributes['class']
  ariaLabel?: string
}>(), {
  ariaLabel: 'breadcrumb',
})
</script>

<template>
  <nav
    :aria-label="props.ariaLabel"
    data-slot="breadcrumb"
    :class="props.class"
  >
    <slot />
  </nav>
</template>
