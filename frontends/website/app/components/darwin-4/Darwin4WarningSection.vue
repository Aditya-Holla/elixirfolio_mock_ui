<template>
  <div class="rounded-sm border border-red-300 bg-red-50 p-4 shadow-lg">
    <div class="flex gap-2">
      <UIcon
        name="i-lucide-triangle-alert"
        class="text-lg text-error"
      />
      <strong>Warnings</strong>
    </div>

    <ul class="mt-4 ml-4 list-disc space-y-2 text-xs">
      <li v-if="warnings?.download_failed">
        Players
        <strong> {{ warnings?.download_failed?.join(', ') }}</strong> data are
        not available. Continuing optimization by dropping from Player list.
      </li>

      <li v-if="warnings?.duplicate_players">
        Duplicate players
        <strong>{{ warnings?.duplicate_players?.join(', ') }}</strong> found.
        Continuing optimization by keeping first entry in Player list.
      </li>

      <li v-if="warnings?.exist_in_assets">
        Players
        <strong>{{ warnings?.exist_in_assets?.join(', ') }}</strong> already
        exists in Asset Diversification Control list. Continuing optimization by
        dropping from Player list.
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
defineProps({
  warnings: {
    type: [Object, null],
    required: true,
  },
})
</script>
