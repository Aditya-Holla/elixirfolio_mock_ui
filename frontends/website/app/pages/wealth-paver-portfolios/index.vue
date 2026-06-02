<template>
  <div class="container flex-1 py-4 text-sm">
    <PortfolioHeader
      title="WealthPaver Portfolios"
      :img-src="WealthPaver"
    >
      <template #description>
        <p>
          These are the portfolios that are available through our partner
          WealthPaver (<a
            href="https://www.wealthpaver.com"
            target="_blank"
            class="text-blue-500"
          >
            www.wealthpaver.com </a>). Portfolios include ones that are quantitatively managed and ones
          that are managed actively by the wealthpaver portfolio management
          team.
        </p>
      </template>
    </PortfolioHeader>

    <PortfolioBody
      class="mt-8"
      partner-type="wealth-paver"
      disable-indices
      view-type="1"
      @select="navigateTo(`${route.path}/${$event?.id}`)"
    />
  </div>
</template>

<script setup lang="ts">
import WealthPaver from '~/assets/images/advisor-partners/wealth-paver.png'

const route = useRoute()
</script>
