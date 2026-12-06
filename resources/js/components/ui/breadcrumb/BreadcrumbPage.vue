<script lang="ts" setup>
import type { HTMLAttributes } from 'vue';
import { cn } from '@/utils/classUtils';

const props = defineProps<{
  class?: HTMLAttributes['class']
}>()
</script>

<template>
  <span
    :class="cn('text-foreground font-semibold', props.class)"
    aria-current="page"
    data-slot="breadcrumb-page"
  >
    <slot />
  </span>
</template>
