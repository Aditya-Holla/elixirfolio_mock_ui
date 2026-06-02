<script setup lang="ts">
const props = defineProps<{
  data: object
}>()
</script>

<template>
  <div
    class="flex space-x-4 rounded-lg border border-orange-300 bg-orange-50 p-4 shadow-lg"
  >
    <div>
      <UIcon
        name="i-lucide-info"
        class="text-2xl text-orange-300"
      />
    </div>
    <div>
      <div
        class="font-bold text-slate-800"
        v-html="data.title"
      />
      <div
        class="text-slate-600"
        v-html="data.message"
      />
    </div>
  </div>
</template>
