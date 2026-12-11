<script setup lang="ts">
import { cn } from '@/utils/classUtils'
import { DialogOverlay, type DialogOverlayProps, useForwardProps } from 'reka-ui'
import { reactiveOmit } from '@vueuse/core'
import type { HTMLAttributes } from 'vue'

const props = defineProps<DialogOverlayProps & { class?: HTMLAttributes['class'] }>()

const delegatedProps = reactiveOmit(props, 'class')

const forwardedProps = useForwardProps(delegatedProps)
</script>

<template>
  <DialogOverlay
    data-slot="dialog-overlay"
    v-bind="forwardedProps"
    :class="cn('data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 fixed inset-0 z-50 bg-black/80', props.class)"
  >
    <slot />
  </DialogOverlay>
</template>
