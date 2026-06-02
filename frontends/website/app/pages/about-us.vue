<template>
  <div class="flex-1 text-sm lg:text-lg">
    <section class="relative flex min-h-screen items-center lg:py-24">
      <div class="container">
        <h1 class="text-center text-lg lg:text-2xl font-bold">
          Our mission is to publish
          <span class="text-secondary-500">research</span> and
          provide rules-based
          <span class="text-secondary-500">portfolio construction tools</span> that examine the historical relationship between
          <span class="text-secondary-500">risk</span> and
          <span class="text-secondary-500">return</span>.
        </h1>

        <p class="mt-8 text-center leading-7 lg:px-8">
          MyStockDNA combines quantitative research with a structured analytical toolset designed to generate model-derived portfolio outputs based on predefined criteria. Our focus is on systematic evaluation — not discretionary portfolio management.
        </p>

        <p class="mt-8 text-center">
          Click below for a brief podcast on myStockDNA
        </p>

        <div class="mt-4 flex justify-center">
          <audio
            controls
            class="lg:w-1/2"
          >
            <source
              :src="`${S3_BUCKET_BASE_URL}/assets/mystockdna-podcast/mystockdna-podcast.mp3`"
              type="audio/mpeg"
            >
            <source
              :src="`${S3_BUCKET_BASE_URL}/assets/mystockdna-podcast/mystockdna-podcast.wav`"
              type="audio/wav"
            >
            <source
              :src="`${S3_BUCKET_BASE_URL}/assets/mystockdna-podcast/mystockdna-podcast.ogg`"
              type="audio/ogg"
            >
          </audio>
        </div>

        <NewsDistributor class="mt-14 lg:mt-28" />
      </div>

      <scroll-to-section :section="sectionTwo" />
    </section>

    <section
      ref="sectionTwo"
      class="relative flex min-h-screen items-center lg:py-24"
    >
      <div class="container">
        <h3 class="text-center text-2xl font-bold">
          How?
        </h3>

        <div class="flex justify-center">
          <img src="/about-us-graph.png">
        </div>

        <p class="mt-8 text-center leading-7 lg:px-8">
          Imagine running along a path that occasionally dips. The deeper the dip, the more effort required to climb back. In markets, a 30% loss requires a gain of more than 40% to recover. Managing the depth and frequency of drawdowns has a measurable impact on long-term compounding.
          <br>
          So how do we systematically evaluate drawdowns and model rule-based, unemotional responses? Using <strong>Darwin</strong>.
        </p>
      </div>

      <scroll-to-section
        :section="sectionThree"
      />
    </section>

    <section
      ref="sectionThree"
      class="relative flex min-h-screen items-center lg:py-24"
    >
      <div class="container text-center">
        <UIcon
          name="i-lucide-cpu"
          class="text-[8rem] text-secondary-500"
        />

        <p class="mt-8 text-center leading-7 lg:px-8">
          <strong>Darwin</strong> is a quantitative portfolio coach built on a predefined, rules-based analytical framework. Using an evolutionary approach, it evaluates selected assets and strategies under consistent criteria and generates model-derived, simulated relative weightings based on historical risk and variability characteristics. Rather than managing portfolios, Darwin provides a structured way to examine how components would have interacted within a portfolio under different market conditions.
        </p>
      </div>

      <scroll-to-section
        :section="sectionFour"
      />
    </section>

    <section
      ref="sectionFour"
      class="relative flex min-h-screen items-center bg-slate-50 lg:py-24"
    >
      <div class="container">
        <h1 class="text-center text-2xl font-bold">
          <span class="text-secondary-500">Quant</span> Professionals
        </h1>

        <div
          class="mt-12 flex flex-col gap-8 lg:flex-row"
        >
          <div class="flex flex-col gap-2 text-center items-center lg:w-1/3">
            <UIcon
              name="i-lucide-shield-half"
              class="text-4xl text-primary-500"
            />
            <strong>Prudent</strong>
            <p class="text-sm lg:text-lg leading-6 text-gray-600">
              We develop quantitative, rules-based models that examine historical risk and variability characteristics across selected assets and strategies within a structured analytical framework.
            </p>
          </div>

          <div class="flex flex-col gap-2 text-center items-center lg:w-1/3">
            <UIcon
              name="i-lucide-scale"
              class="text-4xl text-primary-500"
            />
            <strong>Transparency</strong>
            <p class="text-sm lg:text-lg leading-6 text-gray-600">
              Our methodologies are systematic and consistently applied. Model assumptions, limitations, and hypothetical performance disclosures are clearly presented for review.
            </p>
          </div>

          <div class="flex flex-col gap-2 text-center items-center lg:w-1/3">
            <UIcon
              name="i-lucide-mouse-pointer"
              class="text-4xl text-primary-500"
            />
            <strong>Systematic</strong>
            <p class="text-sm lg:text-lg leading-6 text-gray-600">
              Darwin applies predefined quantitative criteria to generate model-derived, simulated outputs based on historical data. Results are illustrative and do not represent live trading or discretionary investment management.
            </p>
          </div>
        </div>
      </div>
      <scroll-to-section
        :section="sectionFive"
      />
    </section>

    <section
      ref="sectionFive"
      class="mt-12 lg:mt-16 py-32"
    >
      <div class="container">
        <h3 class="text-center text-3xl lg:text-4xl md:text-5xl">
          Meet Our <span class="text-primary-500">Team</span>
        </h3>

        <TeamCarousel class="mt-8 lg:mt-16" />
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import TeamCarousel from '~/components/about-us/TeamCarousel.vue'
import ScrollToSection from '~/components/app/ui/ScrollToSection.vue'
import NewsDistributor from '~/components/about-us/NewsDistributor.vue'

const runtimeConfig = useRuntimeConfig()

const S3_BUCKET_BASE_URL = runtimeConfig.public.S3_BUCKET_BASE_URL

const sectionTwo = useTemplateRef('sectionTwo')
const sectionThree = useTemplateRef('sectionThree')
const sectionFour = useTemplateRef('sectionFour')
const sectionFive = useTemplateRef('sectionFive')
</script>
