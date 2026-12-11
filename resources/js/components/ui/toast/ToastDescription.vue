<script lang="ts" setup>
import { cn } from '@/utils/classUtils';
import { ToastDescription, type ToastDescriptionProps, useForwardProps } from 'reka-ui';
import { reactiveOmit } from '@vueuse/core';
import type { HTMLAttributes } from 'vue';

const props = defineProps<ToastDescriptionProps & { class?: HTMLAttributes['class'] }>()

const delegatedProps = reactiveOmit(props, 'class')

const forwarded = useForwardProps(delegatedProps)
</script>

<template>
  <ToastDescription :class="cn('text-sm font-inter opacity-90', props.class)" v-bind="forwarded">
    <slot />
  </ToastDescription>
</template>
