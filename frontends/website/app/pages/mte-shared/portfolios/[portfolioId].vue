<template>
  <NuxtLayout name="mte-shared">
    <div class="container">
      <PartnerPortfolio
        :portfolio-id="String(route.params.portfolioId)"
        :index-page-link="{
          name: 'MTE Portfolios',
          to: '/mte-shared/portfolios',
        }"
        partner-type="my-stock-dna"
        disable-positions
        disable-breadcrumb-links
      >
        <template #monthly-returns-disclosure>
          <div class="mt-8">
            <strong>Disclosure:</strong>

            <div class="mt-2 text-xs text-gray-500">
              <ul class="ml-6 list-disc">
                <li>Performance Data: Results shown before the blue dot represent back-tested (hypothetical) returns. Results after the blue dot reflect actual live trading performance. Past performance is not indicative of future results.</li>
                <li>
                  Calculation Basis: Returns are presented gross of fees. Actual account performance may vary due to timing of contributions, withdrawals, and portfolio adjustments at the discretion of the investment manager. MyTimeEquity charges a management fee of 1%–2% annually; deduct this to estimate performance net of fees.
                </li>
              </ul>
            </div>
          </div>
        </template>
      </PartnerPortfolio>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
definePageMeta({
  layout: false,
})

const route = useRoute()
</script>
