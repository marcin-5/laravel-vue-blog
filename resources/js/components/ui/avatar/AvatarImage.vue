<script setup lang="ts">
import { AvatarImage, type AvatarImageEmits, type AvatarImageProps, useForwardPropsEmits } from 'reka-ui'

const props = defineProps<AvatarImageProps>()
const emits = defineEmits<AvatarImageEmits>()

const forwarded = useForwardPropsEmits(props, emits)
</script>

<template>
  <AvatarImage
    data-slot="avatar-image"
    v-bind="forwarded"
    :src="props.src"
    class="aspect-square size-full"
  >
    <slot />
  </AvatarImage>
</template>
