<script setup lang="ts">
const props = withDefaults(defineProps<{
  src: string
  autoPlay?: boolean
}>(), {
  autoPlay: false,
})

const runtimeConfig = useRuntimeConfig()
const emit = defineEmits(['play', 'pause', 'complete'])

const S3_BUCKET_BASE_URL = runtimeConfig.public.S3_BUCKET_BASE_URL

const audioPlayer = templateRef('audioPlayer')
const isPlaying = ref(false)

const pause = () => {
  audioPlayer.value?.pause()
}

const reset = () => {
  if (audioPlayer.value) {
    audioPlayer.value.pause()
    audioPlayer.value.currentTime = 0
  }
}

const play = () => {
  audioPlayer.value?.play()
}

const toggleAudio = (_isPlaying: boolean) => {
  if (audioPlayer.value == null) {
    return
  }

  if (_isPlaying) {
    play()
  }
  else {
    pause()
  }
}

const onPlaying = () => {
  isPlaying.value = true
  emit('play')
}

const onPaused = () => {
  isPlaying.value = false
  emit('pause')
}

const handleAudioComplete = () => {
  onPaused()
  emit('complete')
}

// Register audio controller with parent for centralized control
const registerAudio = inject<((controller: AudioController) => void) | null>('registerAudio', null)
const unregisterAudio = inject<((controller: AudioController) => void) | null>('unregisterAudio', null)
const onAudioComplete = inject<(() => void) | null>('onAudioComplete', null)

const controller: AudioController = { pause, play, reset }

const handleAudioCompleteWithCallback = () => {
  handleAudioComplete()
  onAudioComplete?.()
}

onMounted(() => {
  registerAudio?.(controller)
  if (props.autoPlay) {
    toggleAudio(true)
  }
})

onBeforeUnmount(() => {
  unregisterAudio?.(controller)
})

defineExpose({ pause, play, reset })
</script>

<template>
  <UButton
    :icon="isPlaying ? 'i-lucide-pause':'i-lucide-volume-2'"
    variant="soft"
    size="xl"
    class="text-gray-500 rounded-full"
    @click="toggleAudio(!isPlaying)"
  >
    <audio
      ref="audioPlayer"
      :src="`${S3_BUCKET_BASE_URL}/${src}`"
      @ended="handleAudioCompleteWithCallback"
      @play="onPlaying"
      @pause="onPaused"
    />
  </UButton>
</template>
