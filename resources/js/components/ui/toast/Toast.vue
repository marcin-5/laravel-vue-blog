<script lang="ts" setup>
import { cn } from '@/utils/classUtils';
import { ToastRoot, type ToastRootEmits, type ToastRootProps, useForwardPropsEmits } from 'reka-ui';
import { reactiveOmit } from '@vueuse/core';
import type { HTMLAttributes } from 'vue';
import { type ToastVariants, toastVariants } from '.';

const props = defineProps<ToastRootProps & { class?: HTMLAttributes['class']; variant?: ToastVariants['variant']; size?: ToastVariants['size'] }>()
const emits = defineEmits<ToastRootEmits>()

const delegatedProps = reactiveOmit(props, 'class', 'variant', 'size')

const forwarded = useForwardPropsEmits(delegatedProps, emits)
</script>

<template>
  <ToastRoot
    :class="cn(toastVariants({ variant, size }), props.class)"
    v-bind="forwarded"
  >
    <slot />
  </ToastRoot>
</template>
