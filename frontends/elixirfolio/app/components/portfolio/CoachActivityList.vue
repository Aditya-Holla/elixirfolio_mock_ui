<script setup lang="ts">
// The coach's decisions, in plain English. Each entry has an icon, a title, a
// one-line reason, and a timestamp. Shared by the Portfolio compact view and the
// full Coach activity screen.
defineProps<{
  entries: CoachActivity[]
}>()
</script>

<template>
  <ul class="space-y-3">
    <li
      v-for="(entry, i) in entries"
      :key="i"
      class="flex gap-3.5"
    >
      <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-sage-soft">
        <span :class="[entry.icon, 'size-4 text-sage-deep']" />
      </span>
      <div class="min-w-0 flex-1">
        <div class="flex items-baseline justify-between gap-3">
          <p class="font-medium text-ink">
            {{ entry.title }}
          </p>
          <span class="shrink-0 text-xs text-faint">{{ entry.timestamp }}</span>
        </div>
        <p class="mt-0.5 text-sm leading-relaxed text-soft">
          {{ entry.reason }}
        </p>
      </div>
    </li>
  </ul>
</template>
