<script setup lang="ts">
// First-run risk capture. One decision per screen. The risk-profile step is the
// important one: the profile chosen here sets the risk band and volatility target
// Darwin runs every optimization at (see riskParameters / useDarwinEngine).
import { RISK_PROFILES } from '~/stores/riskProfile'

definePageMeta({ layout: 'onboarding' })

const riskProfile = useRiskProfileStore()
const subscription = useSubscriptionStore()

const step = ref(0)
const totalSteps = 4

// Local working copies so nothing persists until the user moves forward.
const goal = ref(riskProfile.goal || '')
const amount = ref<number | null>(riskProfile.amount)
const level = ref(riskProfile.riskLevel)

const goals = [
  { value: 'grow', label: 'Grow my money over the long run' },
  { value: 'income', label: 'Build toward a specific goal' },
  { value: 'learn', label: 'Learn to invest with a system' },
]

const next = () => {
  if (step.value < totalSteps - 1) step.value++
}
const back = () => {
  if (step.value > 0) step.value--
}

const finishProfile = () => {
  riskProfile.goal = goal.value
  riskProfile.amount = amount.value
  next()
}

const commitProfile = () => {
  riskProfile.setRiskLevel(level.value)
  next()
}

const chosenProfile = computed(() => RISK_PROFILES.find(p => p.key === level.value) ?? RISK_PROFILES[1]!)

const subscribeAndEnter = () => {
  subscription.subscribe()
  riskProfile.completeOnboarding()
  navigateTo('/draft')
}

const skipForNow = () => {
  // The user can explore without subscribing; coaching stays gated.
  riskProfile.completeOnboarding()
  navigateTo('/draft')
}
</script>

<template>
  <div>
    <!-- progress -->
    <div class="mb-8 flex items-center gap-1.5">
      <span
        v-for="i in totalSteps"
        :key="i"
        class="h-1 flex-1 rounded-full transition-colors"
        :class="i - 1 <= step ? 'bg-sage' : 'bg-hairline'"
      />
    </div>

    <!-- Step 1: Welcome -->
    <div
      v-if="step === 0"
      class="ef-reveal text-center"
    >
      <h1 class="font-display text-4xl font-bold leading-tight text-ink">
        Most people do not lose to bad picks.
      </h1>
      <p class="mt-3 font-display text-2xl text-soft">
        They lose by selling at the bottom.
      </p>
      <p class="mx-auto mt-5 max-w-md text-soft">
        ElixirFolio is built around that one truth. You draft a team you believe in.
        Darwin coaches it at a risk level you can actually hold, so you stay
        invested and keep the compounding most people give up.
      </p>
      <p class="mx-auto mt-4 max-w-md text-sm text-faint">
        Darwin, the engine behind ElixirFolio, was co-architected with a professor at
        UT McCombs. It has five years of live operating history on roughly $270M
        through our affiliated institutional platform.
      </p>
      <UButton
        color="primary"
        size="lg"
        class="mt-8"
        @click="next"
      >
        Get started
      </UButton>
    </div>

    <!-- Step 2: Light profile -->
    <div
      v-else-if="step === 1"
      class="ef-reveal"
    >
      <h2 class="font-display text-3xl font-bold text-ink">
        A couple of quick things
      </h2>
      <p class="mt-2 text-soft">
        This helps us frame the numbers in dollars you recognize.
      </p>

      <div class="mt-7 space-y-6">
        <div>
          <p class="mb-2 text-sm font-medium text-ink">
            What are you here to do?
          </p>
          <div class="space-y-2">
            <button
              v-for="g in goals"
              :key="g.value"
              type="button"
              class="flex w-full items-center justify-between rounded-xl border px-4 py-3 text-left text-[15px] transition-colors"
              :class="goal === g.value ? 'border-sage bg-sage-soft text-ink' : 'border-hairline bg-card text-soft hover:border-sage/50'"
              @click="goal = g.value"
            >
              {{ g.label }}
              <span
                v-if="goal === g.value"
                class="i-lucide-check size-4 text-sage-deep"
              />
            </button>
          </div>
        </div>

        <div>
          <label class="mb-2 block text-sm font-medium text-ink">
            Roughly how much are you looking to invest?
          </label>
          <div class="flex items-center gap-2 rounded-xl border border-hairline bg-card px-4 py-3 focus-within:border-sage">
            <span class="text-soft">$</span>
            <input
              v-model.number="amount"
              type="number"
              min="0"
              placeholder="10,000"
              class="w-full bg-transparent text-[15px] text-ink outline-none placeholder:text-faint"
            >
          </div>
          <p class="mt-1.5 text-xs text-faint">
            A rough number is fine. It does not change the price: a flat 14.99 per month either way.
          </p>
        </div>
      </div>

      <div class="mt-8 flex items-center justify-between">
        <button
          type="button"
          class="text-sm text-soft hover:text-ink"
          @click="back"
        >
          Back
        </button>
        <UButton
          color="primary"
          size="lg"
          @click="finishProfile"
        >
          Continue
        </UButton>
      </div>
    </div>

    <!-- Step 3: Risk profile (the important one) -->
    <div
      v-else-if="step === 2"
      class="ef-reveal"
    >
      <h2 class="font-display text-3xl font-bold text-ink">
        Pick the risk profile that fits you.
      </h2>
      <p class="mt-2 text-soft">
        This is the one dial that matters. It sets how hard Darwin manages risk on
        your team. There is no right answer, only the one you can stick with.
      </p>

      <div class="mt-6">
        <RiskProfilePicker
          v-model="level"
          :base-amount="amount || 10000"
        />
      </div>

      <div class="mt-5 rounded-xl bg-sage-soft/60 p-4 text-sm leading-relaxed text-soft">
        The average investor panics near a 20 to 25% drop. Picking more risk than you
        can hold does not help: extra theoretical return is fiction if you sell at the
        bottom. Darwin holds your team to the profile you choose, and you can change it
        later.
      </div>

      <div class="mt-8 flex items-center justify-between">
        <button
          type="button"
          class="text-sm text-soft hover:text-ink"
          @click="back"
        >
          Back
        </button>
        <UButton
          color="primary"
          size="lg"
          @click="commitProfile"
        >
          Set my profile
        </UButton>
      </div>
    </div>

    <!-- Step 4: Subscribe -->
    <div
      v-else
      class="ef-reveal"
    >
      <h2 class="font-display text-3xl font-bold text-ink">
        One flat price. The whole product.
      </h2>
      <p class="mt-2 text-soft">
        No AUM fees. No tiers. No upsells. The same ElixirFolio whether your team is
        worth 1,000 or 1,000,000.
      </p>

      <div class="mt-7 rounded-2xl border border-hairline bg-card p-6">
        <div class="flex items-baseline gap-1">
          <span class="font-display text-4xl font-bold text-ink">$14.99</span>
          <span class="text-soft">per month</span>
        </div>
        <ul class="mt-5 space-y-2.5 text-[15px] text-soft">
          <li class="flex items-start gap-2.5">
            <span class="i-lucide-check mt-0.5 size-4 shrink-0 text-sage-deep" />
            Darwin coaches your team at your {{ chosenProfile.label }} profile
          </li>
          <li class="flex items-start gap-2.5">
            <span class="i-lucide-check mt-0.5 size-4 shrink-0 text-sage-deep" />
            We do not charge AUM fees and we do not profit from your trading activity
          </li>
          <li class="flex items-start gap-2.5">
            <span class="i-lucide-check mt-0.5 size-4 shrink-0 text-sage-deep" />
            Cancel any time
          </li>
        </ul>
      </div>

      <div class="mt-8 flex items-center justify-between">
        <button
          type="button"
          class="text-sm text-soft hover:text-ink"
          @click="skipForNow"
        >
          Explore first
        </button>
        <UButton
          color="primary"
          size="lg"
          @click="subscribeAndEnter"
        >
          Subscribe and start building
        </UButton>
      </div>
    </div>
  </div>
</template>
