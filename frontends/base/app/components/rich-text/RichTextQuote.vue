<script setup lang="ts">
const props = defineProps<{
  data: any
}>()
</script>

<template>
  <div
    class="relative rounded-lg border border-orange-200 shadow-lg"
    :class="data.alignment === 'center' ? 'p-8' : 'bg-orange-50 p-12'"
  >
    <UIcon
      name="i-lucide-quote"
      class="absolute top-0 text-orange-400"
      :class="
        data.alignment === 'center'
          ? 'left-1/2 -mt-6 -ml-6 rounded-full bg-orange-100 p-4 text-xl shadow-sm'
          : 'left-0 mt-8 ml-8 text-3xl'
      "
    />
    <div
      :class="{ 'text-center': data.alignment === 'center' }"
      class="space-y-2 p-4"
    >
      <div
        class="text-xl"
        v-html="data.text"
      />
      <div
        class="text-sm text-slate-600"
        v-html="data.caption"
      />
    </div>
  </div>
</template>
