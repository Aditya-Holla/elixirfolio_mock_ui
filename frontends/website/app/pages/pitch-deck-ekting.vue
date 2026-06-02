<template>
  <div class="container -mb-24 h-screen">
    <iframe
      v-if="show"
      src="/storage/pitch-deck-ekting-v1.pdf#view=fitH"
      class="h-4/5 w-full"
    />
  </div>
</template>

<script setup lang="ts">
const show = ref(false)

onMounted(() => {
  const timeoutId = setTimeout(() => {
    show.value = true
    clearTimeout(timeoutId)
  }, 1000)
})
</script>
