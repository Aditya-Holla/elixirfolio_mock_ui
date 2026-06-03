<script setup lang="ts">
// Settings: edit the one risk input (the drawdown limit, which re-runs the
// optimization parameters), manage the subscription, and a stubbed brokerage link.
const riskProfile = useRiskProfileStore()
const subscription = useSubscriptionStore()
const portfolio = usePortfolioStore()

const draftLevel = ref(riskProfile.riskLevel)
const savedLevel = ref(false)
const dirty = computed(() => draftLevel.value !== riskProfile.riskLevel)

const saveProfile = async () => {
  riskProfile.setRiskLevel(draftLevel.value)
  savedLevel.value = true
  // Re-coach so the change flows into the live portfolio immediately.
  await portfolio.recoach()
  setTimeout(() => (savedLevel.value = false), 2500)
}
</script>

<template>
  <div class="px-8 py-8">
    <header class="mb-6">
      <h1 class="font-display text-3xl font-bold text-ink">
        Settings
      </h1>
      <p class="mt-1.5 text-soft">
        Your risk limit, your subscription, your linked brokerage.
      </p>
    </header>

    <div class="max-w-2xl space-y-5">
      <!-- Risk profile -->
      <EfCard
        padded
        class="ef-reveal ef-reveal-1"
      >
        <h2 class="font-display text-lg font-bold text-ink">
          Your risk profile
        </h2>
        <p class="mt-1 text-sm text-soft">
          The one dial that matters. It sets how hard Darwin manages risk on your
          team. Change it and Darwin re-coaches the team to the new profile.
          <NuxtLink
            to="/risk"
            class="text-sage-deep hover:text-sage"
          >
            See how the profiles compare.
          </NuxtLink>
        </p>

        <div class="mt-5">
          <RiskProfilePicker
            v-model="draftLevel"
            :base-amount="riskProfile.amount || 10000"
          />
        </div>

        <div class="mt-4 flex items-center justify-end gap-3">
          <span
            v-if="savedLevel"
            class="flex items-center gap-1.5 text-sm text-sage-deep"
          >
            <span class="i-lucide-check size-4" />
            Saved and re-coached
          </span>
          <UButton
            color="primary"
            :disabled="!dirty"
            @click="saveProfile"
          >
            Save profile
          </UButton>
        </div>
      </EfCard>

      <!-- Subscription -->
      <EfCard
        id="subscription"
        padded
        class="ef-reveal ef-reveal-2 scroll-mt-8"
      >
        <h2 class="font-display text-lg font-bold text-ink">
          Subscription
        </h2>
        <div class="mt-4 flex items-center justify-between rounded-2xl border border-hairline bg-card-2 p-5">
          <div>
            <div class="flex items-baseline gap-1">
              <span class="font-display text-2xl font-bold text-ink">$14.99</span>
              <span class="text-sm text-soft">per month</span>
            </div>
            <p class="mt-1 text-sm text-soft">
              <span
                v-if="subscription.active"
                class="text-sage-deep"
              >Active since {{ subscription.since }}.</span>
              <span v-else>Not subscribed yet.</span>
            </p>
          </div>
          <UButton
            v-if="!subscription.active"
            color="primary"
            size="lg"
            @click="subscription.subscribe"
          >
            Subscribe
          </UButton>
          <UButton
            v-else
            color="neutral"
            variant="outline"
            @click="subscription.cancel"
          >
            Cancel plan
          </UButton>
        </div>
        <p class="mt-3 text-xs leading-relaxed text-faint">
          One flat price. No AUM fees, no tiers, no upsells, the same product whether
          your team is worth 1,000 or 1,000,000. We do not charge AUM fees and we do
          not profit from your trading activity.
        </p>
      </EfCard>

      <!-- Linked brokerage (stub) -->
      <EfCard
        padded
        class="ef-reveal ef-reveal-3"
      >
        <h2 class="font-display text-lg font-bold text-ink">
          Linked brokerage
        </h2>
        <p class="mt-1 text-sm text-soft">
          Connect a brokerage so Darwin's lineup can be placed for you. Coming soon.
        </p>
        <div class="mt-4 flex items-center justify-between rounded-2xl border border-dashed border-hairline p-5">
          <div class="flex items-center gap-3">
            <span class="i-lucide-link size-5 text-faint" />
            <span class="text-sm text-soft">No brokerage linked</span>
          </div>
          <UButton
            color="neutral"
            variant="outline"
            disabled
          >
            Connect (soon)
          </UButton>
        </div>
      </EfCard>
    </div>
  </div>
</template>
