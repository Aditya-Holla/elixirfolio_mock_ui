<template>
  <UCollapsible
    v-model:open="isExpanded"
    :ui="{ root: 'px-4 py-1', content: 'pb-2 mt-2 lg:container' }"
  >
    <div
      class="flex items-center justify-between lg:justify-center cursor-pointer"
    >
      <p class="text-xs text-gray-600 leading-snug select-none truncate">
        <strong>Disclaimer</strong>: myStockDNA publishes educational, hypothetical investment tools and research—not personalized advice—and results shown should be seen as hypothetical, not real.
      </p>
      <UIcon
        :name="isExpanded ? 'lucide:chevron-up' : 'lucide:chevron-down'"
        class="ml-3 shrink-0 text-gray-400"
      />
    </div>

    <template #content>
      <UAlert
        color="neutral"
        variant="subtle"
        title="Disclaimer"
        icon="i-lucide-message-square-warning"
      >
        <template #description>
          <p class="text-xs text-gray-500">
            myStockDNA operates as a publisher of investment models and is not a registered investment adviser. We provide impersonal, generic investment information for educational and informational purposes only and do not offer personalized investment advice, recommendations, or portfolio management services, consistent with the publisher exemption under applicable law.

            This page presents historical simulations and theoretical research examples. All outputs and examples are hypothetical and illustrative and do not represent actual trading, portfolio construction, or client performance. Performance results shown assume 0% advisory and trading fees by default, do not reflect execution, slippage, platform-specific charges, or account-specific considerations, and past performance is not indicative of future results.

            Read our full disclosure
            <NuxtLink
              to="/disclosure"
              class="text-blue-500"
            > here </NuxtLink>.
          </p>
        </template>
      </UAlert>
    </template>
  </UCollapsible>
</template>

<script setup lang="ts">
const isExpanded = ref(false)
</script>
