<script setup lang="ts">
const router = useRouter()

const sectionTwo = ref(null)
const sectionThree = ref(null)
const sectionFour = ref(null)
const sectionFive = ref(null)
const isDisclaimerModalVisible = ref(true)
const onDisclaimerReject = () => {
  router.push('/')
}
</script>

<template>
  <div class="flex-1 lg:text-lg">
    <section class="relative -mt-24 flex min-h-screen items-center py-24">
      <div class="container">
        <AIAlphaLogo class="h-26 lg:h-52 place-self-center" />
        <p class="mt-8 text-center leading-7 lg:px-8">
          Ai Alpha is a next-generation, signal-based strategy firm designed specifically for advisors, RIAs, TAMPs, and
          platforms aiming to deliver tactical, risk-aware, and intelligently constructed portfolios—without the need to
          build infrastructure themselves.
        </p>
      </div>
      <scroll-to-section
        :section="sectionTwo"
      />
    </section>

    <section
      ref="sectionTwo"
      class="relative flex min-h-screen items-center bg-slate-50 py-24"
    >
      <div class="container">
        <h1 class="text-center text-2xl font-bold">
          Why <span class="text-secondary-500">Ai Alpha</span> ?
        </h1>

        <div
          class="mt-12 flex flex-col items-center justify-between space-y-8 lg:flex-row lg:items-start lg:space-y-0 lg:space-x-8"
        >
          <div class="flex flex-col space-y-2 items-center text-center lg:w-1/4">
            <UIcon
              name="i-lucide-wifi"
              class="size-12 text-primary-500"
            />
            <strong>Signals and Implementation Infrastructure</strong>
            <p class="text-sm lg:text-lg leading-6 text-gray-600">
              Unlike traditional firms that stop at signals, Ai Alpha bridges the gap by
              connecting signal engines to the complete implementation stack,
              offering a robust and integrated investment solution
            </p>
          </div>

          <div class="flex flex-col space-y-2 items-center text-center lg:w-1/4">
            <UIcon
              name="i-lucide-handshake"
              class="size-12 text-primary-500"
            />
            <strong>Exclusive Fund Partnerships</strong>
            <p class="text-sm lg:text-lg leading-6 text-gray-600">
              Our models and strategies are automatically executed in your
              brokerage account by our RIA partners, and you have complete
              control and visibility.
            </p>
          </div>

          <div class="flex flex-col space-y-2 items-center text-center lg:w-1/4">
            <UIcon
              name="i-nimbus-ecosystem"
              class="size-12 text-primary-500"
            />
            <strong>Curated Advisor Ecosystem</strong>
            <p class="text-sm lg:text-lg leading-6 text-gray-600">
              Ai Alpha's selective partner stack addresses critical advisor
              challenges such as risk management, tax optimization, planning,
              insurance, and execution, allowing advisors to concentrate
              fully on growth and client service
            </p>
          </div>

          <div class="flex flex-col space-y-2 items-center text-center lg:w-1/4">
            <UIcon
              name="i-icon-park-twotone-circular-connection"
              class="size-12 text-primary-500"
            />
            <strong>Flexible, Platform-Agnostic Delivery</strong>
            <p class="text-sm lg:text-lg leading-6 text-gray-600">
              Ai Alpha seamlessly integrates into your existing tech stack and
              compliance model, accommodating fee-only, hybrid, insurance-licensed,
              or platform-based advisory models
            </p>
          </div>
        </div>
      </div>
      <scroll-to-section
        :section="sectionThree"
      />
    </section>

    <section
      ref="sectionThree"
      class="relative flex min-h-screen items-center bg-slate-50 py-24"
    >
      <div class="container">
        <h1 class="text-center text-2xl font-bold">
          Core <span class="text-secondary-500">Offerings</span>
        </h1>

        <p class="mt-8 text-center leading-7 lg:px-8">
          Ai Alpha is proud to distribute myStockDNA's revolutionary Darwin models, which expertly manage
          portfolio risk while striving to deliver superior returns. Together, we empower financial advisors, hedge
          funds, family offices, and individual investors with the tools needed to build resilient, adaptive portfolios.
        </p>

        <div
          class="mt-12 flex flex-col items-center justify-between space-y-8 lg:flex-row lg:items-start lg:space-y-0 lg:space-x-8"
        >
          <div class="flex flex-col space-y-2 items-center text-center lg:w-1/2">
            <UIcon
              name="i-lucide-wifi"
              class="size-12 text-primary-500"
            />
            <strong>Signal & Strategy Licensing</strong>
            <p class="text-sm lg:text-lg leading-6 text-gray-600">
              Ai Alpha develops, and licenses proprietary model
              portfolios and allocation signals powered by
              machine learning and technical regime analysis.
            </p>

            <p class="text-sm lg:text-lg leading-6 text-gray-600">
              Delivery methods include direct licensing to advisors
              and RIAs, distribution via TAMPs and OCIO
              platforms, integration into custodian model
              marketplaces, and hosting on tools such as FINIAT,
              Wavvest, UX Wealth, and StratiFi.
            </p>
          </div>

          <div class="flex flex-col space-y-2 items-center text-center lg:w-1/2">
            <UIcon
              name="i-nimbus-ecosystem"
              class="size-12 text-primary-500"
            />
            <strong>Strategic Ecosystem Promotion</strong>
            <p class="text-sm lg:text-lg leading-6 text-gray-600">
              Ai Alpha serves as a curated connector, introducing
              advisors to essential fintech and infrastructure
              partners, simplifying the implementation, tracking,
              and explanation of investment strategies.
            </p>
          </div>
        </div>
      </div>
      <scroll-to-section
        :section="sectionFour"
      />
    </section>

    <section
      ref="sectionFour"
      class="relative flex min-h-screen items-center bg-slate-50 py-24"
    >
      <div class="container">
        <h3 class="text-center text-4xl md:text-5xl">
          Meet Our <span class="text-primary-500">Team</span>
        </h3>

        <AiAlphaTeamCarousel class="mt-16" />
      </div>

      <scroll-to-section
        :section="sectionFive"
      />
    </section>

    <section
      ref="sectionFive"
      class="relative flex min-h-screen items-center bg-slate-50 py-32"
    >
      <div class="container">
        <div class="flex space-x-2 text-primary-500 place-self-center items-center font-bold text-3xl lg:text-5xl">
          <span>Explore</span>
          <AIAlphaLogo class="h-10 lg:h-20" />
          <span>Today</span>
        </div>

        <p class="mt-8 text-center leading-7 lg:px-8">
          Discover how Ai Alpha, in collaboration with myStockDNA, can transform your approach to investing
          with smarter strategies.
          To learn more or begin your journey with Ai Alpha, please contact us at <a
            href="mailto:info@my-aialpha.com"
            class="block text-info-500 hover:text-info-600"
          >
            info@my-aialpha.com
          </a>
        </p>
      </div>
    </section>

    <AIAlphaDisclaimerModal
      v-model:open="isDisclaimerModalVisible"
      @accept="isDisclaimerModalVisible = false"
      @reject="onDisclaimerReject"
    />
  </div>
</template>
