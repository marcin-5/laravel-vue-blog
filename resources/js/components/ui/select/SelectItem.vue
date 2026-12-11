<script lang="ts" setup>
import { cn } from '@/utils/classUtils';
import { Check } from '@lucide/vue';
import { SelectItem, SelectItemIndicator, type SelectItemEmits, type SelectItemProps, SelectItemText, useForwardPropsEmits } from 'reka-ui';
import { reactiveOmit } from '@vueuse/core';
import type { HTMLAttributes } from 'vue';

const props = defineProps<SelectItemProps & { class?: HTMLAttributes['class'] }>()
const emits = defineEmits<SelectItemEmits>()

const delegatedProps = reactiveOmit(props, 'class')

const forwardedProps = useForwardPropsEmits(delegatedProps, emits)
</script>

<template>
  <SelectItem
    :class="
      cn(
        'relative flex w-full cursor-default select-none items-center rounded-sm py-1.5 pl-8 pr-2 text-sm outline-none focus:bg-accent focus:text-accent-foreground data-[disabled]:pointer-events-none data-[disabled]:opacity-50',
        props.class,
      )
    "
    v-bind="forwardedProps"
    :value="props.value"
  >
    <span class="absolute left-2 flex h-3.5 w-3.5 items-center justify-center">
      <SelectItemIndicator>
        <Check class="h-4 w-4" />
      </SelectItemIndicator>
    </span>

    <SelectItemText>
      <slot />
    </SelectItemText>
  </SelectItem>
</template>
