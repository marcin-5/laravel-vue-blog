<script setup lang="ts">
import { cn } from '@/utils/classUtils'
import { DialogTitle, type DialogTitleProps, useForwardProps } from 'reka-ui'
import { reactiveOmit } from '@vueuse/core'
import type { HTMLAttributes } from 'vue'

const props = defineProps<DialogTitleProps & { class?: HTMLAttributes['class'] }>()

const delegatedProps = reactiveOmit(props, 'class')

const forwardedProps = useForwardProps(delegatedProps)
</script>

<template>
  <DialogTitle
    data-slot="sheet-title"
    :class="cn('text-foreground font-semibold', props.class)"
    v-bind="forwardedProps"
  >
    <slot />
  </DialogTitle>
</template>
