<script setup lang="ts">
import { CollapsibleContent, type CollapsibleContentEmits, type CollapsibleContentProps, useForwardPropsEmits } from 'reka-ui'

const props = defineProps<CollapsibleContentProps>()
const emits = defineEmits<CollapsibleContentEmits>()

const forwarded = useForwardPropsEmits(props, emits)
</script>

<template>
  <CollapsibleContent
    data-slot="collapsible-content"
    v-bind="forwarded"
  >
    <slot />
  </CollapsibleContent>
</template>
