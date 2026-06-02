<script setup lang="ts">
defineProps<{ open: boolean }>()
const emit = defineEmits<{ acknowledge: [] }>()
</script>

<template>
  <UModal
    :open="open"
    :dismissible="false"
    :ui="{ width: 'sm:max-w-lg' }"
  >
    <template #content>
      <div class="p-6">
        <!-- Icon + title -->
        <div class="flex items-start gap-4 mb-5">
          <div class="shrink-0 w-11 h-11 rounded-full bg-amber-100 flex items-center justify-center">
            <UIcon
              name="i-lucide-shield-alert"
              class="size-5 text-amber-600"
            />
          </div>
          <div>
            <h2 class="text-base font-semibold text-highlighted">
              Important Disclaimer
            </h2>
            <p class="text-xs text-muted mt-0.5">
              Please read before continuing
            </p>
          </div>
        </div>

        <!-- Divider -->
        <div class="h-px bg-border mb-5" />

        <!-- Body -->
        <div class="space-y-3 text-sm text-default leading-relaxed mb-6">
          <p>
            <strong class="text-highlighted">MyStockDNA is not a financial advisor</strong>
            and does not provide personalised investment, tax, legal, or financial advice.
          </p>
          <p>
            All tools, data, and analysis provided on this platform are for
            <strong class="text-highlighted">informational and educational purposes only</strong>.
            They do not constitute a recommendation to buy, sell, or hold any security or financial product.
          </p>
          <p>
            Past performance is not indicative of future results. Trading and investing involve risk,
            including the possible loss of principal. You are solely responsible for any decisions
            you make based on the information provided here.
          </p>
          <p>
            Always consult a qualified financial professional before making investment decisions.
          </p>
        </div>

        <UButton
          color="primary"
          block
          @click="emit('acknowledge')"
        >
          I Understand — Continue
        </UButton>
      </div>
    </template>
  </UModal>
</template>
