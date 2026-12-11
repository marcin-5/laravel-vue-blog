<script lang="ts" setup>
import { cn } from '@/utils/classUtils';
import { ToastTitle, type ToastTitleProps, useForwardProps } from 'reka-ui';
import { reactiveOmit } from '@vueuse/core';
import type { HTMLAttributes } from 'vue';

const props = defineProps<ToastTitleProps & { class?: HTMLAttributes['class'] }>()

const delegatedProps = reactiveOmit(props, 'class')

const forwarded = useForwardProps(delegatedProps)
</script>

<template>
  <ToastTitle :class="cn('text-md [&+div]:text-sm', props.class)" v-bind="forwarded">
    <slot />
  </ToastTitle>
</template>
