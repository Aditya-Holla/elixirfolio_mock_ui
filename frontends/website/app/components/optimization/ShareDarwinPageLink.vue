<template>
  <UButton
    :color="copied?'success':'neutral'"
    icon="i-lucide-share-2"
    :label="copied?'Copied':'Share Link'"
    variant="soft"
    :ui="{ base: 'w-32 justify-center py-3' }"
    @click="copy(link)"
  />
</template>

<script setup lang="ts">
import qs from 'qs'

const props = defineProps<{
  parameters: object
  players: object[]
  indicators: object[]
}>()

const link = computed(() => {
  const players = props.players
    .filter(player => !!player.id)
    .map(player => `${player.id},${player.min},${player.max},${player.type}`)
    .join('|')

  const indicators = props.indicators
    .map(indicator => `${indicator.id},${indicator.type}`)
    .join('|')

  const params = {
    ...props.parameters.optimization_configuration,
    ...props.parameters.optimization_service,
    players,
    indicators,
  }

  const domain = window.location.host
  const scheme = domain.endsWith('.test') ? 'http' : 'https'

  const query = qs.stringify(params)

  return `${scheme}://${domain}/darwin?${query}`
})

const { copy, copied } = useClipboard()
</script>
