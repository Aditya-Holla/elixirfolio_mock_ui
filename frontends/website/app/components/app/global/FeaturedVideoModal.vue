<template>
  <UModal
    v-model:open="open"
    title="MyStockDNA Intro"
    description="Watch the MyStockDNA introduction video"
  >
    <template #body>
      <div class="bg-white p-2">
        <iframe
          class="z-30 aspect-video w-screen lg:w-full"
          src="https://www.youtube.com/embed/evxU_7Te3Es?autoplay=1&iv_load_policy=0&modestbranding=1&loop=1&playlist=evxU_7Te3Es"
          title="MyStockDna Intro"
          frameborder="0"
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
          allowfullscreen
        />
      </div>
    </template>
  </UModal>
</template>

<script setup lang="ts">
const open = defineModel({ type: Boolean })
</script>
