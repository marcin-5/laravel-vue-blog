<script lang="ts" setup>
import { cn } from '@/utils/classUtils';
import { ToastViewport, type ToastViewportProps, useForwardProps } from 'reka-ui';
import { reactiveOmit } from '@vueuse/core';
import type { HTMLAttributes } from 'vue';

const props = defineProps<ToastViewportProps & { class?: HTMLAttributes['class'] }>()

const delegatedProps = reactiveOmit(props, 'class')

const forwarded = useForwardProps(delegatedProps)
</script>

<template>
  <ToastViewport :class="cn('fixed top-0 z-100 flex max-h-screen w-full flex-col-reverse p-4 sm:top-auto sm:right-0 sm:bottom-0 sm:flex-col md:max-w-115', props.class)" v-bind="forwarded" />
</template>
