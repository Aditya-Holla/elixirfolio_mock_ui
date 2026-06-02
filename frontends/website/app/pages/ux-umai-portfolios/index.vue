<template>
  <div class="container flex-1 py-4 text-sm">
    <PortfolioHeader
      title="UX Blended Active Portfolios and UX UMAi Portfolios"
      img-src="/partners/UxWealth-logo-blue.png"
    >
      <template #description>
        <p>
          What if instead of an investor selecting managers or strategies; we
          could have strategies compete to deserve the right to be in a
          portfolio?
        </p>

        <p>
          Darwin in this scenario is used to manage the allocation across
          several different strategies. As explained in our video, think of
          stocks like players and strategies as “teams”. Players compete to get
          selected for a team. However, once selected for the team, they work
          together to achieve the goal of winning. Here are the portfolios that
          our advisor network has access to via UX Wealth (<a
            href="https://www.uxwp.com"
            target="_blank"
            class="text-blue-500"
          >
            www.uxwp.com </a>). Each portfolio has "curated" strategies competing for allocation.
          The conservative portfolio avoids any strategies that use leveraged
          and inverse ETF products.
        </p>
      </template>
    </PortfolioHeader>

    <PortfolioBody
      class="mt-8"
      disable-indices
    >
      <UXBlendedPortfolioList title="UX Blended Active Portfolios">
        <template #description>
          <p>
            UX Blended Active Portfolios were created in conjunction with UX
            by having some of the best money managers on their platform
            compete for allocation within a portfolio. The links below take
            you to the theoretical returns of each. myStockDNA is not tracking
            the actual returns for these portfolios.
          </p>
        </template>
      </UXBlendedPortfolioList>

      <PortfoliosList
        view-type="1"
        partner-type="ux-wealth"
        title="UX UMAi Portfolios"
        class="mt-12"
        @select="navigateTo(`${route.path}/${$event?.id}`)"
      >
        <template #description>
          <p>
            UMAi portfolios were created with several strategies that were
            engineered by the myStockDNA team to be complementary to each
            other.
          </p>
        </template>
      </PortfoliosList>
    </PortfolioBody>
  </div>
</template>

<script setup lang="ts">
const route = useRoute()
</script>
