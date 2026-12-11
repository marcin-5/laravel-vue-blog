<script setup lang="ts">
import { cn } from '@/utils/classUtils'
import { DialogDescription, type DialogDescriptionProps, useForwardProps } from 'reka-ui'
import { reactiveOmit } from '@vueuse/core'
import type { HTMLAttributes } from 'vue'

const props = defineProps<DialogDescriptionProps & { class?: HTMLAttributes['class'] }>()

const delegatedProps = reactiveOmit(props, 'class')

const forwardedProps = useForwardProps(delegatedProps)
</script>

<template>
  <DialogDescription
    data-slot="sheet-description"
    :class="cn('text-muted-foreground text-sm', props.class)"
    v-bind="forwardedProps"
  >
    <slot />
  </DialogDescription>
</template>
