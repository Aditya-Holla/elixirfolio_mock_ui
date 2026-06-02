<template>
  <div
    ref="introContainerRef"
    class="relative flex justify-center lg:w-4/5"
  >
    <SwitchItem>
      What happens when
      <span class="text-secondary-500">
        random
      </span>
      stocks are disciplined by risk-focused rules?
      <br>

      <template #sub-text>
        Our
        <NuxtLink
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          to="/blind-folded-chimp"
        >
          Blindfolded Chimp
        </NuxtLink>
        simulation shows how structured evaluation can alter historical risk-adjusted outcomes.
      </template>
    </SwitchItem>

    <SwitchItem>
      Can focusing on
      <span class="text-secondary-500">risk</span>
      change the
      <span class="text-secondary-500">return</span>
      conversation?
      <br>
      <template #sub-text>
        Our
        <NuxtLink
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          to="https://winningbynotlosing.substack.com/"
        >
          Winning by Not Losing
        </NuxtLink>
        philosophy illustrates how systematic rules respond to volatility and shifting market conditions.
      </template>
    </SwitchItem>

    <SwitchItem>
      Can a <span class="text-secondary-500">portfolio</span> be built like a team — where players
      <span class="text-secondary-500">compete</span> to qualify and then
      <span class="text-secondary-500">collaborate</span> to perform?
      <br>
      <template #sub-text>
        Inspired by a
        <NuxtLink
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          to="/moneyball-investing-book"
        >
          Moneyball
        </NuxtLink>
        mindset, components are evaluated using predefined rules and then assessed collectively to illustrate how they interact as a portfolio.
      </template>
    </SwitchItem>

    <SwitchItem>
      Can players be
      <span class="text-secondary-500">systematically constructed</span>
      to serve defensive, market-neutral, or aggressive roles?

      <br>
      <template #sub-text>
        <NuxtLink
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          to="/strategies"
        >
          SMAi strategies
        </NuxtLink>
        apply predefined quantitative rules to generate simulated exposures aligned with distinct analytical risk profiles.
      </template>
    </SwitchItem>

    <SwitchItem>
      Is it possible to design a portfolio where players
      <span class="text-secondary-500">compete</span> and
      <span class="text-secondary-500">collaborate</span>
      within a structured framework?
      <br>
      <template #sub-text>
        <NuxtLink
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          to="/portfolios"
        >
          UMAi portfolios
        </NuxtLink>
        evaluate multiple SMAi strategies collectively to illustrate how distinct risk roles interact under predefined rules.
      </template>
    </SwitchItem>

    <SwitchItem>
      Introducing
      <span class="text-secondary-500">Darwin:</span>
      A Quantitative Portfolio Coach
      <br>
      <template #sub-text>
        <NuxtLink
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          to="/darwin-latest"
        >
          Darwin
        </NuxtLink>
        applies systematic criteria to transform market data into disciplined analytical models.
      </template>
    </SwitchItem>

    <SwitchItem>
      Is beating the S&P every period an
      <span class="text-secondary-500">impossible</span>
      expectation?
      <br>
      <template #sub-text>
        The
        <NuxtLink
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          to="https://winningbynotlosing.substack.com/p/the-impossible-ask"
        >
          “Impossible Ask”
        </NuxtLink>
        examines how managing risk and investor behavior may matter more than chasing short-term outperformance.
      </template>
    </SwitchItem>
  </div>
</template>

<script setup lang="ts">
import { gsap } from 'gsap'
import SwitchItem from '~/components/home/HeaderSwitcher/SwitchItem.vue'

const introContainerRef = ref()
const introTextDomNodes = ref([])

onMounted(() => {
  introTextDomNodes.value
    = introContainerRef.value?.querySelectorAll('#intro-text')

  introTextDomNodes.value.forEach((slide) => {
    gsap.set(slide, { opacity: 0 })
  })

  const animateItem = (index) => {
    if (index >= introTextDomNodes.value.length) {
      index = 0
    }

    const currentItem = introTextDomNodes.value[index]

    gsap
      .timeline({
        onComplete: () => {
          animateItem(index + 1)
        },
      })
      .to(currentItem, { autoAlpha: 1, duration: 1, zIndex: 30 })
      .to(currentItem, { autoAlpha: 0, duration: 1, zIndex: 0 }, '+=4')
  }

  animateItem(0)
})
</script>
