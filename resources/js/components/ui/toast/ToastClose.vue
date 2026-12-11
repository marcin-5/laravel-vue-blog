<script lang="ts" setup>
import { cn } from '@/utils/classUtils';
import { X } from '@lucide/vue';
import { ToastClose, type ToastCloseProps, useForwardProps } from 'reka-ui';
import { reactiveOmit } from '@vueuse/core';
import type { HTMLAttributes } from 'vue';

const props = defineProps<ToastCloseProps & {
  class?: HTMLAttributes['class']
}>()

const delegatedProps = reactiveOmit(props, 'class')

const forwarded = useForwardProps(delegatedProps)
</script>

<template>
  <ToastClose :class="cn('absolute top-1 right-1 rounded-md p-1 text-foreground/50 opacity-0 transition-opacity hover:text-foreground focus:opacity-100 focus:outline-hidden focus:ring-1 group-hover:opacity-100 group-[.destructive]:text-red-300 group-[.destructive]:hover:text-red-50 group-[.destructive]:focus:ring-red-400 group-[.destructive]:focus:ring-offset-red-600', props.class)" v-bind="forwarded">
    <X class="h-4 w-4" />
  </ToastClose>
</template>
