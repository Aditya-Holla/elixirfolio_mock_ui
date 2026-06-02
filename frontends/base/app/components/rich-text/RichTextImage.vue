<script setup lang="ts">
defineProps<{
  data: object
}>()
</script>

<template>
  <div
    class="flex flex-col items-center"
    :class="{ 'w-full bg-slate-50 p-4': data.withBackground }"
  >
    <img
      :src="data.url"
      :class="{
        'border p-2 shadow-sm': data.withBorder,
        'w-full': data.stretched,
      }"
    >
    <p
      v-if="data.caption"
      class="mt-4 text-sm text-slate-600"
      v-html="data.caption"
    />
  </div>
</template>
