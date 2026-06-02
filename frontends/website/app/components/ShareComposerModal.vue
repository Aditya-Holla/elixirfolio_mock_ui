<script setup lang="ts">
const open = defineModel<boolean>('open', { required: true })

const props = defineProps<{
  canonicalUrl: string
  title: string
  summaryText: string
  getImageFile?: () => Promise<File | null>
  initialChannel?: 'x' | 'linkedin' | 'copy'
}>()

const emit = defineEmits<{
  shared: [channel: string]
}>()

const toast = useToast()
const { copy: copyLink, copied: linkCopied } = useClipboard({ copiedDuring: 2000 })
const { copy: copyText, copied: textCopied } = useClipboard({ copiedDuring: 2000 })

type Channel = 'x' | 'linkedin' | 'copy'
const activeChannel = ref<Channel>(props.initialChannel ?? 'x')
const sparklineDataUrl = ref<string | null>(null)
const isCapturingImage = ref(false)
const xText = ref('')
const liText = ref('')

const xCharCount = computed(() => xText.value.length + TWITTER_URL_CHARS)
const xIsOverLimit = computed(() => xCharCount.value > TWITTER_MAX_CHARS)
const disclosure = computed(() => props.summaryText.split('\n').at(-1) ?? '')
const canNativeShare = computed(() => import.meta.client && typeof navigator?.share === 'function')
const close = () => (open.value = false)

const channels: { key: Channel, label: string, icon: string }[] = [
  { key: 'x', label: 'Post on X', icon: 'i-simple-icons-x' },
  { key: 'linkedin', label: 'LinkedIn', icon: 'i-simple-icons-linkedin' },
  { key: 'copy', label: 'More', icon: 'i-lucide-copy' },
]

watch(open, async (isOpen) => {
  if (!isOpen) {
    if (sparklineDataUrl.value?.startsWith('blob:')) URL.revokeObjectURL(sparklineDataUrl.value)
    sparklineDataUrl.value = null
    return
  }

  activeChannel.value = props.initialChannel ?? 'x'
  xText.value = buildXDraftText(props.summaryText)
  liText.value = buildLinkedInDraftText(props.summaryText, props.canonicalUrl)

  if (!props.getImageFile) return
  isCapturingImage.value = true
  try {
    const file = await props.getImageFile()
    if (file) sparklineDataUrl.value = URL.createObjectURL(file)
  }
  finally {
    isCapturingImage.value = false
  }
})

const onPostToX = () => {
  window.open(buildXIntentUrl(xText.value, props.canonicalUrl), '_blank', 'noopener,noreferrer')
  emit('shared', 'x')
  close()
}

const onCopyLinkedInText = () => copyText(liText.value)

const onOpenLinkedIn = () => {
  window.open(buildLinkedInIntentUrl(props.canonicalUrl), '_blank', 'noopener,noreferrer')
  emit('shared', 'linkedin')
  close()
}

const onCopyLink = async () => {
  await copyLink(props.canonicalUrl)
  emit('shared', 'copy_link')
}

const onDownloadImage = async () => {
  if (!props.getImageFile) return
  const file = sparklineDataUrl.value
    ? new File([await (await fetch(sparklineDataUrl.value)).blob()], 'sparkline.png', { type: 'image/png' })
    : await props.getImageFile()
  if (!file) {
    toast.add({ title: 'Couldn\'t generate image', color: 'error' })
    return
  }
  const a = document.createElement('a')
  a.href = URL.createObjectURL(file)
  a.download = file.name
  a.click()
  URL.revokeObjectURL(a.href)
  emit('shared', 'download')
}

const onNativeShare = async () => {
  try {
    await navigator.share({ title: props.title, text: props.summaryText, url: props.canonicalUrl })
    emit('shared', 'native')
    close()
  }
  catch (e) {
    if (e instanceof Error && e.name !== 'AbortError') {
      toast.add({ title: 'Sharing not available on this browser', color: 'error' })
    }
  }
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Share performance snapshot"
    :ui="{ content: 'max-w-lg' }"
  >
    <template #body>
      <div class="space-y-4">
        <div class="w-full overflow-hidden rounded-lg border border-slate-200 bg-slate-50 aspect-1200/630 flex items-center justify-center">
          <img
            v-if="sparklineDataUrl"
            :src="sparklineDataUrl"
            :alt="`${title} performance chart`"
            class="w-full h-full object-cover"
          >
          <UIcon
            v-else-if="isCapturingImage"
            name="i-lucide-loader-circle"
            class="animate-spin text-3xl text-slate-300"
          />
          <UIcon
            v-else
            name="i-lucide-image-off"
            class="text-3xl text-slate-300"
          />
        </div>

        <div class="flex gap-1 rounded-lg bg-slate-100 p-1">
          <button
            v-for="ch in channels"
            :key="ch.key"
            type="button"
            class="flex flex-1 items-center justify-center gap-1.5 rounded-md px-2 py-1.5 text-sm font-medium transition-colors"
            :class="activeChannel === ch.key
              ? 'bg-white text-slate-900 shadow-sm'
              : 'text-slate-500 hover:text-slate-700'"
            @click="activeChannel = ch.key"
          >
            <UIcon
              :name="ch.icon"
              class="text-base shrink-0"
            />
            <span>{{ ch.label }}</span>
          </button>
        </div>

        <template v-if="activeChannel === 'x'">
          <div class="relative">
            <textarea
              v-model="xText"
              rows="4"
              class="w-full resize-none rounded-lg border px-3 py-2 text-sm leading-relaxed text-slate-800 focus:outline-none focus:ring-2"
              :class="xIsOverLimit ? 'border-red-300 focus:ring-red-300' : 'border-slate-200 focus:ring-blue-300'"
            />
            <span
              class="absolute bottom-2 right-3 text-xs tabular-nums"
              :class="xIsOverLimit ? 'font-medium text-red-500' : 'text-slate-400'"
            >
              {{ xCharCount }}/{{ TWITTER_MAX_CHARS }}
            </span>
          </div>
          <div class="flex items-center gap-1.5 rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-500">
            <UIcon
              name="i-lucide-link"
              class="shrink-0"
            />
            <span class="truncate">{{ canonicalUrl }}</span>
          </div>
          <UButton
            color="neutral"
            class="w-full justify-center"
            :disabled="xIsOverLimit"
            icon="i-simple-icons-x"
            @click="onPostToX"
          >
            Post on X
          </UButton>
        </template>

        <template v-else-if="activeChannel === 'linkedin'">
          <p class="text-xs text-slate-500">
            LinkedIn doesn't support pre-filled text. Copy the draft below, then paste it after LinkedIn opens.
          </p>
          <textarea
            v-model="liText"
            rows="7"
            class="w-full resize-none rounded-lg border border-slate-200 px-3 py-2 text-sm leading-relaxed text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-300"
          />
          <div class="flex gap-2">
            <UButton
              :color="textCopied ? 'success' : 'neutral'"
              variant="outline"
              class="flex-1 justify-center"
              :icon="textCopied ? 'i-lucide-clipboard-check' : 'i-lucide-clipboard'"
              @click="onCopyLinkedInText"
            >
              {{ textCopied ? 'Copied!' : 'Copy text' }}
            </UButton>
            <UButton
              color="primary"
              class="flex-1 justify-center"
              icon="i-simple-icons-linkedin"
              @click="onOpenLinkedIn"
            >
              Open LinkedIn
            </UButton>
          </div>
        </template>

        <template v-else>
          <div class="space-y-2">
            <UButton
              :color="linkCopied ? 'success' : 'neutral'"
              variant="outline"
              class="w-full justify-start"
              :icon="linkCopied ? 'i-lucide-clipboard-check' : 'i-lucide-link'"
              @click="onCopyLink"
            >
              {{ linkCopied ? 'Link copied!' : 'Copy link' }}
            </UButton>
            <UButton
              v-if="getImageFile"
              color="neutral"
              variant="outline"
              class="w-full justify-start"
              icon="i-lucide-image-down"
              @click="onDownloadImage"
            >
              Download sparkline PNG
            </UButton>
            <UButton
              v-if="canNativeShare"
              color="neutral"
              variant="outline"
              class="w-full justify-start"
              icon="i-lucide-share-2"
              @click="onNativeShare"
            >
              Share via…
            </UButton>
          </div>
        </template>

        <p class="text-xs leading-snug text-slate-400">
          {{ disclosure }}
        </p>
      </div>
    </template>
  </UModal>
</template>
