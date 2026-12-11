<script setup lang="ts">
import { cn } from '@/utils/classUtils'
import { AvatarFallback, type AvatarFallbackProps, useForwardProps } from 'reka-ui'
import { reactiveOmit } from '@vueuse/core'
import type { HTMLAttributes } from 'vue'

const props = defineProps<AvatarFallbackProps & { class?: HTMLAttributes['class'] }>()

const delegatedProps = reactiveOmit(props, 'class')

const forwardedProps = useForwardProps(delegatedProps)
</script>

<template>
  <AvatarFallback
    data-slot="avatar-fallback"
    v-bind="forwardedProps"
    :class="cn('bg-muted flex size-full items-center justify-center rounded-full', props.class)"
  >
    <slot />
  </AvatarFallback>
</template>
