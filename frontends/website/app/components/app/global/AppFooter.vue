<template>
  <UFooter class="border-t border-t-default bg-gray-50">
    <template #top>
      <UContainer class="flex justify-between pt-24">
        <UFooterColumns :columns="columns" />
        <WebsiteAppLogo
          class="hidden h-24 opacity-25 grayscale transition-all duration-300 hover:opacity-100 hover:grayscale-0 md:block"
        />
      </UContainer>
      <UContainer class="mt-8 space-y-4 text-sm text-gray-600">
        <p>
          MyStockDNA and all its content is for Investment Professional Use Only.
        </p>
        <p>
          MyStockDNA is an Internet-based publication (the 'Site'), not an
          investment advisor or Broker/Dealer. It's not registered as an
          investment adviser with any regulatory agency. It relies on the
          'publisher's exclusion' from the definition of 'investment adviser'
          under Section 202(a)(11) of the Investment Advisers Act of 1940 and
          state securities laws. The Site offers impersonal investment models
          without personalized advice. It does not solicit transactions or provide
          tailored services. Users don't receive investment management or
          portfolio review. myStockDNA is an independent entity and is not
          affiliated with, nor does it have any sponsorship or endorsement
          relationships with, any annuity, mutual fund, or exchange-traded fund
          (ETF) sponsors or their affiliates. Our investment models, research, and
          analyses are developed independently, without influence from any
          annuity, mutual fund or ETF sponsors or their affiliates. Our focus is
          on providing objective and independent market insights to assist our
          members in making informed investment decisions for their clients.
        </p>
        <p>
          Important Disclosure Regarding Investment Models: Investment models,
          including myStockDNA's, are for informational purposes only. Past
          performance doesn't predict future results. Models have limitations and
          may overlook events, economic changes, or other factors impacting
          investments. Advisors must consider investors' goals, risk tolerance,
          and time horizon.
        </p>
        <p>
          Unless otherwise noted, all returns posted on this site and in our
          videos are considered Hypothetical Performance. HYPOTHETICAL PERFORMANCE
          RESULTS HAVE MANY INHERENT LIMITATIONS, SOME OF WHICH ARE DESCRIBED
          BELOW. NO REPRESENTATION IS BEING MADE THAT ANY ACCOUNT WILL OR IS
          LIKELY TO ACHIEVE PROFITS OR LOSSES SIMILAR TO THOSE SHOWN. IN FACT,
          THERE ARE FREQUENTLY SHARP DIFFERENCES BETWEEN HYPOTHETICAL PERFORMANCE
          RESULTS AND THE ACTUAL RESULTS SUBSEQUENTLY ACHIEVED BY ANY PARTICULAR
          TRADING PROGRAM. ONE OF THE LIMITATIONS OF HYPOTHETICAL PERFORMANCE
          RESULTS IS THAT THEY ARE GENERALLY PREPARED WITH THE BENEFIT OF
          HINDSIGHT. IN ADDITION, HYPOTHETICAL TRADING DOES NOT INVOLVE FINANCIAL
          RISK, AND NO HYPOTHETICAL TRADING RECORD CAN COMPLETELY ACCOUNT FOR THE
          IMPACT OF FINANCIAL RISK IN ACTUAL TRADING. FOR EXAMPLE, THE ABILITY TO
          WITHSTAND LOSSES OR ADHERE TO A PARTICULAR TRADING PROGRAM IN SPITE OF
          TRADING LOSSES ARE MATERIAL POINTS WHICH CAN ALSO ADVERSELY AFFECT
          ACTUAL TRADING RESULTS. THERE ARE NUMEROUS OTHER FACTORS RELATED TO THE
          MARKETS IN GENERAL OR TO THE IMPLEMENTATION OF ANY SPECIFIC TRADING
          PROGRAM WHICH CANNOT BE FULLY ACCOUNTED FOR IN THE PREPARATION OF
          HYPOTHETICAL PERFORMANCE RESULTS AND ALL OF WHICH CAN ADVERSELY AFFECT
          ACTUAL TRADING RESULTS.
        </p>
        <p>
          Conduct extensive due diligence before investing. Speak to your tax,
          compliance and/or investment professional prior to investing. All
          investing involves the risk of loss of some, or all principal invested.
          For additional disclosures, please click the "Disclosures" link below.
        </p>
      </UContainer>
    </template>

    <template #left>
      <p class="text-xs text-gray-500">
        &copy; {{ new Date().getFullYear() }} MyStockDNA LLC. All rights reserved.
      </p>
    </template>
  </UFooter>
</template>

<script setup lang="ts">
const columns = [
  {
    label: 'Links',
    children: [
      { label: 'Home', to: '/' },
      { label: 'Darwin', to: '/darwin-latest' },
      { label: 'Strategies', to: '/strategies' },
      { label: 'About Us', to: '/about-us' },
      { label: 'Contact Us', to: '/contact-us' },
    ],
  },
  {
    label: 'Legal',
    children: [
      { label: 'Privacy Policy', to: '/privacy-policy' },
      { label: 'Terms', to: '/terms-of-service' },
      { label: 'Disclosures', to: '/disclosure' },
      { label: 'Artificial Intelligence Disclosure', to: 'https://mystockdna.blogspot.com/2025/03/demystifying-ai-claim-how-were-ensuring.html', target: '_blank' },
    ],
  },
]
</script>
