<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/utils/classUtils'
import { Primitive, type PrimitiveProps, useForwardProps } from 'reka-ui'
import { reactiveOmit } from '@vueuse/core'
import { type SidebarMenuButtonVariants, sidebarMenuButtonVariants } from '.'

export interface SidebarMenuButtonProps extends PrimitiveProps {
  variant?: SidebarMenuButtonVariants['variant']
  size?: SidebarMenuButtonVariants['size']
  isActive?: boolean
  class?: HTMLAttributes['class']
}

const props = withDefaults(defineProps<SidebarMenuButtonProps>(), {
  as: 'button',
  variant: 'default',
  size: 'default',
})

const delegatedProps = reactiveOmit(props, 'class', 'variant', 'size', 'isActive')
const forwardedProps = useForwardProps(delegatedProps)
</script>

<template>
  <Primitive
    data-slot="sidebar-menu-button"
    data-sidebar="menu-button"
    :data-size="size"
    :data-active="isActive"
    :class="cn(sidebarMenuButtonVariants({ variant, size }), props.class)"
    v-bind="{ ...forwardedProps, ...$attrs }"
  >
    <slot />
  </Primitive>
</template>
