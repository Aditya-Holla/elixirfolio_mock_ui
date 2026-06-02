<script setup lang="ts">
const views = ref([{ icon: 'i-lucide-layout-grid', slot: 'card-view' }])

const partners = ref([
  { name: 'UT Austin', title: 'Research Partner', image: '/partners/mccomb-school-of-business-ut-austin.svg', info: 'We are collaborating with Prof. Kumar Muthuraman at the University of Texas at Austin to improve and enhance Darwin.', link: 'https://www.mccombs.utexas.edu/', imageClass: 'w-full' },
  { name: 'Ai Alpha', title: 'Registered Signal Provider Firm', image: '/partners/ai-alpha-logo.png', info: 'A signal provider firm that provides advisors, RIAs, TAMPs, and platforms with tactical, risk-aware, and intelligently constructed portfolios without the need to build the infrastructure themselves. Common ownership exists between MyStockDNA and AiAlpha. This affiliation is disclosed in AiAlpha’s Form ADV.', link: 'https://www.my-aialpha.com/' },
  { name: 'UX Wealth', title: 'Leading AI-First TAMP', image: '/partners/UxWealth-logo-blue.png', info: 'A top-tier platform for modern RIAs, specializing in Artificial Intelligence and Machine Learning investment technologies. UX Wealth Partners serves as a premier turnkey asset management platform for forward-thinking advisors.', link: 'https://www.uxwp.com/', dedicatedPage: '/ux-umai-portfolios#list' },
  { name: 'FINIAT', title: 'Next-Gen Wealthtech Platform', image: '/partners/finiat.png', info: 'A customizable wealthtech platform that enables advisors to create, manage, and expand personalized investment strategies through the use of AI-powered portfolio tools, white-labeled TAMP infrastructure, and client engagement features.', link: 'https://www.finiat.com/', imageClass: 'lg:w-1/2' },
  { name: 'Wavvest', title: 'Next-Gen Wealthtech Platform', image: '/partners/wavvest.png', info: 'An integrated operating system that includes planning, AI-powered note-taking, tax, insurance, estate, and investment services, along with a full back-office. It is designed to help advisors scale their practice with co-branded client experiences and automation.', link: 'https://www.wavvest.com/', imageClass: 'bg-black lg:w-[80%]' },
  { name: 'StratiFi', title: 'Risk Management Platform', image: '/partners/strati-fi.svg', info: 'A comprehensive risk and compliance platform featuring PRISM risk-factor scoring, proactive account monitoring, IPS proposals, and seamless integrations. It allows firms to manage risk at both the firm and client level, attract prospects, and scale their operations.', link: 'https://www.stratifi.com/' },
  { name: 'GraniteShares ETFs', title: 'Innovative ETF Provider', image: '/partners/graniteShares-etfs.svg', info: 'A provider of high-conviction, cost-effective ETF strategies focused on commodities, income, and concentrated equity themes. We utilize GraniteShares ETFs to offer distinct exposures, such as inflation hedging and alternative income, enhancing its AI-driven models with low-cost, high-impact investment tools.', link: 'https://www.graniteshares.com/' },
  { name: 'BondBloxx ETFs', title: 'Fixed Income-Focused ETF Provider', image: '/partners/bond-bloxx-efts.svg', info: 'An ETF issuer that specializes in providing precisely targeted exposure to various fixed-income sectors, durations, and credit qualities. We utilize BondBloxx ETFs to precisely manage interest rate and credit risk within its models, facilitating dynamic and efficient fixed-income allocations that are not possible with traditional bond funds.', link: 'https://bondbloxxetf.com/', imageClass: 'bg-black p-2 lg:w-[80%]' },
  { name: 'WealthPaver', title: 'Next-Gen Wealthtech Platform', image: '/partners/wealth-paver-logo.png', info: 'WealthPaver is partnering with MyStockDNA to bridge the gap between traditional wealth planning and modern financial technology. Together, we offer families and organizations exclusive access to institutional-grade quantitative models for more resilient and intelligent growth.', link: 'https://wealthpaver.com/', imageClass: 'lg:w-[100%]', dedicatedPage: '/wealth-paver-portfolios' },
])
</script>

<template>
  <div>
    <MultiViewContainer
      :views="views"
      class="mt-4"
    >
      <template #actions>
        <slot name="actions" />
      </template>

      <template #card-view>
        <div class="flex flex-col items-center">
          <h2 class="text-2xl">
            Our Partners
          </h2>
          <TheDivider class="mt-4 w-24" />
          <p class="mt-8 text-center text-sm lg:text-base">
            MyStockDNA maintains independent research relationships with various industry participants. These relationships are focused on research collaboration, data analysis, and information-sharing. Any references to third parties are provided for informational purposes only and do not constitute an endorsement, recommendation, or joint delivery of investment services.
          </p>
        </div>

        <div class="mt-8 grid md:grid-cols-2 lg:grid-cols-3 gap-4">
          <PartnerCard
            v-for="(partner, index) in partners"
            :key="index"
            :partner="partner"
          />
        </div>
      </template>
    </MultiViewContainer>
  </div>
</template>
