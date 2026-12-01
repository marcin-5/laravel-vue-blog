<script lang="ts" setup>
import type { HTMLAttributes } from 'vue';
import { cn } from '@/utils/classUtils';

const props = defineProps<{
  class?: HTMLAttributes['class']
}>()
</script>

<template>
  <ol
    :class="cn('text-muted-foreground flex flex-wrap items-center gap-1.5 text-sm wrap-break-word sm:gap-2.5', props.class)"
    data-slot="breadcrumb-list"
  >
    <slot />
  </ol>
</template>
