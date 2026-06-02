<script setup lang="ts">
import TickerReelItem from '~/components/blind-folded-chimp/TickerReelItem.vue'

defineProps<{
  reel: object
  isSpinning: boolean
}>()

const emit = defineEmits(['setCustomSymbol'])
</script>

<template>
  <div class="wheel relative">
    <div class="reel-container">
      <div class="reel">
        <TickerReelItem
          v-for="ticker in reel.tickers"
          :key="ticker.id"
          :ticker="ticker"
          class="item text-[1.2rem] md:text-[2rem] lg:text-[3.75rem]"
          @set-custom-symbol="
            (symbol) => emit('setCustomSymbol', { reel, symbol })
          "
        />
      </div>
    </div>
    <hr
      class="pointer-events-none absolute top-1/2 left-0 z-30 -mt-1 w-full border-gray-300 md:border-b-2"
    >
  </div>
</template>

<style scoped>
span,
.reel-container {
  position: absolute;
}

.reel,
.item {
  width: 100%;
  height: 100%;
  transform-style: preserve-3d;
  user-select: none;
}

.wheel {
  height: 100px;
  overflow: hidden;
  margin: auto;
  position: relative;
}

.reel-container {
  perspective: 2000px;
  width: 100px;
  height: 120px;
  left: 50%;
  top: 50%;
  transform: translate(-50%, -50%);
}
.item {
  display: flex;
  justify-content: center;
  border-radius: 5px;
  backface-visibility: hidden;
}

span {
  display: flex;
  align-items: center;
}
</style>
