<script setup lang="ts">
import type { ComponentPublicInstance } from 'vue'
import { v4 as uuidv4 } from 'uuid'
import { gsap } from 'gsap'
import TickerReel from '~/components/blind-folded-chimp/TickerReel.vue'
import RouletteWheel from '~/assets/audios/roulette-wheel.mp3'
import ToggleField from '~/components/app/form/ToggleField.vue'

const emit = defineEmits(['optimize', 'reset', 'showOptions'])

const runtimeConfig = useRuntimeConfig()

const noOfPlayers = ref(7)
const winners = ref([])
const spinAudio = ref<HTMLAudioElement | null>(null)
const isSectorDiversificationEnabled = ref(true)
const isLoadingSymbols = ref(true)

const shuffle = array => array.sort(() => Math.random() - 0.5)

const sectorGroups = [
  ['eat'],
  ['play'],
  ['play'],
  ['live'],
  ['live'],
  ['fight'],
  ['save'],
]

const symbols = ref<object[]>([])

const fetchSymbols = async () => {
  const { data: tickers } = await useGet(`${runtimeConfig.public.MTE_BASE_URL}/tickers`, {
    filters: ref({
      countries: 'usa',
      only_blind_folded_chimp_tickers: 1,
    }),
    options: {},
    params: {
      per_page: 1000,
      include: 'tags',
    },
  })

  symbols.value = (tickers?.data as object[]) || []
}

const generateTickerListForReel = (sectors: string[]) => {
  let _symbols = symbols.value

  if (isSectorDiversificationEnabled.value) {
    _symbols = _symbols.filter(
      (ticker: object) =>
        ticker.tags?.filter(
          (tag: object) =>
            tag?.type == 'blind-folded-chimp' && sectors.includes(tag?.slug),
        ).length > 0,
    )
  }

  _symbols = shuffle([..._symbols])
  _symbols.length = 10

  return _symbols.map((ticker: object) => ticker?.symbol)
}

const generateRandomTickers = (sectors: string[]) => {
  let winner = null
  let tickers = []

  do {
    tickers = generateTickerListForReel(sectors)
    winner = tickers[Math.floor(Math.random() * 10)]
  } while (winners.value.includes(winner))

  winners.value.push(winner)

  tickers = tickers.map((symbol, index) => ({
    index,
    symbol,
  }))

  return { winner, tickers }
}

const createNewReels = (noOfReels: number, index = 0) => {
  const _reels = []

  for (let i = index; i <= noOfReels - 1; i++) {
    const { winner, tickers } = generateRandomTickers(sectorGroups[i])

    _reels.push({
      id: i,
      isOnHold: false,
      winner,
      customSymbol: null,
      domNode: null as ComponentPublicInstance | null,
      tickers,
    })
  }

  return _reels
}

const reels = ref<ReturnType<typeof createNewReels>>([])
const reelsRef = ref()

const isSpinning = ref(false)

const onSpin = () => {
  if (isSpinning.value) return

  emit('reset')

  isSpinning.value = true

  winners.value = []

  const timeline = gsap
    .timeline({
      paused: true,
      onComplete: () => {
        isSpinning.value = false
      },
    })
    .set('.ring', { rotationX: -90 })
    .set('.item', {
      rotateX: i => i * -36,
      transformOrigin: '50% 50% -220px',
      z: 220,
    })

  reels.value.forEach((reel, reelIndex) => {
    const { winner, tickers } = generateRandomTickers(sectorGroups[reelIndex])
    reel.winner = winner
    reel.tickers = tickers
  })

  reels.value.forEach((reel) => {
    if (reel.isOnHold) return

    const reelDomNode = reel.domNode?.$el?.querySelector('.reel')

    timeline
      .set(reelDomNode, { rotationX: -90 })
      .set(reelDomNode?.querySelectorAll('.item'), {
        rotateX: i => i * -36,
        transformOrigin: '50% 50% -220px',
        z: 220,
      })
  })

  rotate(timeline)

  timeline.play()
  spinAudio.value?.play()
}

const rotate = (timeline) => {
  const maxDuration = (spinAudio.value?.duration ?? 4) + 1

  reels.value.forEach((reel, index) => {
    if (reel.isOnHold) {
      return
    }

    const reelDomNode = reel.domNode.$el?.querySelector('.reel')
    const multiplier = 360 / reel.tickers?.length

    const rotation
      = reel.tickers?.findIndex(ticker => reel.winner === ticker.symbol)
        * multiplier

    let duration = maxDuration - Math.floor(maxDuration / (1 + index))

    if (index === 0) {
      duration = duration + 2
    }

    if (reels.value.length - 1 == index) {
      duration = maxDuration
    }

    timeline.to(
      reelDomNode,
      {
        rotationX: rotation,
        duration,
        ease: 'power3',
      },
      '<',
    )
  })
}

const onSetCustomSymbol = ({ reel, symbol }) => {
  const _reel = reels.value.find(i => i.id === reel.id)
  _reel.customSymbol = symbol
}

const onOptimize = () => {
  const players: Player[] = []
  reels.value
    .map((reel) => {
      const symbol = reel.winner
      const customSymbol = reel.customSymbol

      if (customSymbol === '') return null

      return customSymbol ?? symbol
    })
    .filter(i => i !== null)
    .forEach((symbol) => {
      players.push({
        uuid: uuidv4(),
        id: symbol.toUpperCase(),
        name: symbol.toUpperCase(),
        type: 'ticker',
        min: 0,
        max: 100,
      })
    })

  emit('optimize', players)
}

const addReels = () => {
  reels.value.push(...createNewReels(noOfPlayers.value, reels.value.length))
}

onMounted(async () => {
  spinAudio.value = new Audio(RouletteWheel)

  await fetchSymbols()
  reels.value = createNewReels(noOfPlayers.value)
  isLoadingSymbols.value = false

  nextTick(() => {
    reels.value.forEach((reel) => {
      reel.domNode = reelsRef.value[reel.id]
    })

    onSpin()
  })
})
</script>

<template>
  <div>
    <div class="mb-2 flex items-center justify-between md:mb-4">
      <ToggleField
        v-model="isSectorDiversificationEnabled"
        orientation="horizontal"
        :disabled="isSpinning || isLoadingSymbols"
        label="Sector Diversification"
      />
      <UButton
        icon="i-lucide-settings"
        :disabled="isSpinning || isLoadingSymbols"
        variant="ghost"
        color="neutral"
        :ui="{ base: 'text-slate-400' }"
        @click="$emit('showOptions')"
      />
    </div>
    <div class="console mt-4 divide-x divide-gray-400 border-4 border-accented">
      <div
        v-if="isLoadingSymbols"
        class="flex flex-1 items-center justify-center gap-2 py-10 text-sm text-gray-400"
      >
        <UIcon
          name="i-lucide-loader-circle"
          class="animate-spin"
        />
        Picking stocks from the market...
      </div>
      <template v-else>
        <TickerReel
          v-for="reel in reels"
          ref="reelsRef"
          :key="reel.id"
          :reel="reel"
          :is-spinning="isSpinning"
          class="w-1/5 flex-1 font-ticker"
          @toggle="reel.isOnHold = !reel.isOnHold"
          @set-custom-symbol="onSetCustomSymbol"
        />
      </template>
    </div>
    <div class="mt-8 flex justify-center gap-4">
      <UButton
        label="Spin"
        icon="i-lucide-dices"
        color="secondary"
        :loading="isSpinning"
        :disabled="isLoadingSymbols"
        size="xl"
        :ui="{ base: 'w-[12rem] justify-center' }"
        loading-icon="i-lucide-loader-circle"
        @click="onSpin"
      />
      <UButton
        label="Optimize"
        icon="i-lucide-play"
        color="info"
        :disabled="isSpinning || isLoadingSymbols"
        :ui="{ base: 'w-[12rem] justify-center' }"
        @click="onOptimize"
      />
    </div>
  </div>
</template>

<style scoped>
.console {
  min-height: 120px;
  display: flex;
  flex-wrap: wrap;
  margin: auto;
  width: 100%;
  height: 100%;
  transform-style: preserve-3d;
  user-select: none;
}
</style>
