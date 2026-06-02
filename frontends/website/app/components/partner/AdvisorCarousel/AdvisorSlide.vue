<template>
  <div>
    <div class="flex justify-center">
      <img
        :src="advisorPartner.imgSrc"
        class="h-20"
        :class="classes"
      >
    </div>

    <div class="mt-4 flex justify-center text-sm">
      <UButton
        v-if="advisorPartner?.link"
        :to="advisorPartner.link"
        target="_blank"
        rel="nofollow noopenner"
        trailing-icon="i-lucide-external-link"
        :label="advisorPartner.label"
        variant="link"
        color="info"
        :ui="{ trailingIcon: 'size-3 text-slate-400' }"
      />

      <UButton
        v-if="advisorPartner?.internalLink"
        :to="advisorPartner.internalLink"
        icon="i-lucide-bar-chart-2"
        variant="link"
        color="info"
        target="_blank"
        rel="nofollow noopenner"
        :ui="{ leadingIcon: 'size-3 text-slate-400' }"
      />

      <slot name="additional" />
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps({
  advisorPartner: {
    type: Object,
    required: true,
  },
  classes: {
    type: String,
    default: '',
  },
})
</script>
