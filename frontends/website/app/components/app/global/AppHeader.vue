<template>
  <UHeader
    class="backdrop-blur-md bg-transparent"
    :ui="{ root: 'border-none py-4' }"
  >
    <template #title>
      <div class="flex space-x-4">
        <WebsiteAppLogo class="h-[60px] lg:h-[85px]" />
        <div class="flex self-end mb-0.5 lg:mb-1">
          <span class="whitespace-nowrap text-[8px] lg:text-[12px] self-end text-gray-500">For Financial Professionals</span>
        </div>
      </div>
    </template>

    <template #right>
      <UNavigationMenu
        class="hidden lg:flex"
        :items="navItems"
        variant="link"
        highlight
      >
        <template #with-info-content="{ item }">
          <ul class="grid grid-cols-2 gap-2 p-2">
            <li
              v-for="child in item.children"
              :key="child.label"
            >
              <UPopover
                v-if="child.info"
                mode="hover"
                arrow
                :open-delay="500"
              >
                <NuxtLink
                  :to="child.to"
                  :target="child?.target"
                  class="flex flex-col gap-1 rounded-md px-3 py-2 hover:bg-elevated/50 transition-colors"
                >
                  <div class="flex items-center gap-1.5">
                    <UIcon
                      v-if="child.icon"
                      :name="child.icon"
                      class="size-4 shrink-0 text-muted"
                    />
                    <span class="text-sm font-medium text-highlighted">{{ child.label }}</span>
                  </div>
                  <span class="text-xs text-muted">{{ child.description }}</span>
                </NuxtLink>
                <template #content>
                  <div class="max-w-sm whitespace-pre-wrap border-t-4 border-orange-500 p-4 text-sm text-slate-600">
                    {{ child.info }}
                  </div>
                </template>
              </UPopover>
              <NuxtLink
                v-else
                :to="child.to"
                :target="child?.target"
                class="flex flex-col gap-1 rounded-md px-3 py-2 hover:bg-elevated/50 transition-colors"
              >
                <div class="flex items-center gap-1.5">
                  <UIcon
                    v-if="child.icon"
                    :name="child.icon"
                    class="size-4 shrink-0 text-muted"
                  />
                  <span class="text-sm font-medium text-highlighted">{{ child.label }}</span>
                </div>
                <span class="text-xs text-muted">{{ child.description }}</span>
              </NuxtLink>
            </li>
          </ul>
        </template>
      </UNavigationMenu>
      <UDropdownMenu
        class="hidden lg:flex"
        :items="profileMenuItems"
        :ui="{ content: 'w-64' }"
      >
        <UButton
          color="neutral"
          variant="link"
          :ui="{ base: 'ring-2 ring-gray-200 rounded-full p-0', leadingAvatarSize: 'lg' }"
          :title="user?.name"
          :avatar="{
            alt: user?.name ?? '',
            icon: !isLoggedIn ? 'i-lucide-user' : undefined,
          }"
        />
        <template #account="{ item }">
          <UUser
            :name="item.name"
            :description="item.email"
            :avatar="{ alt: item.name }"
            size="md"
            class="px-1 py-1.5"
          />
        </template>
      </UDropdownMenu>
    </template>

    <template #body>
      <UUser
        v-if="isLoggedIn"
        :name="user?.name"
        :description="user?.email"
        :avatar="{ alt: user?.name }"
        class="py-4 px-2"
      />
      <UNavigationMenu
        :items="navItems"
        orientation="vertical"
      />
      <USeparator />
      <UNavigationMenu
        :items="profileNavItems"
        orientation="vertical"
      />
    </template>
  </UHeader>

  <VueModal
    v-model="isShowLoginForm"
    hide-close-button
    disable-actions
  >
    <UserRegistration
      class="mt-8"
      @done="isShowLoginForm = false"
    />
  </VueModal>

  <AIAlphaDisclaimerModal v-model:open="isDisclaimerModalVisible" />
</template>

<script setup lang="ts">
import UserRegistration from '~/components/user-registration/UserRegistration.vue'

const { isLoggedIn, user, logout } = useAuth()
const router = useRouter()

const isShowLoginForm = ref(false)
const isDisclaimerModalVisible = ref(false)

const showLoginForm = () => {
  isShowLoginForm.value = true
}

const onOpenAIAlphaDisclaimer = () => {
  isDisclaimerModalVisible.value = true
}

const navItems = [
  {
    label: 'Blind-folded Chimp',
    icon: 'i-emojione-monotone-monkey',
    to: '/blind-folded-chimp',
  },
  {
    label: 'Learn',
    icon: 'i-lucide-book-open',
    children: [
      {
        label: 'Moneyball Investing',
        icon: 'i-lucide-book-marked',
        to: '/moneyball-investing-book',
        description: 'Learn about Winning by not Losing and how our models work.',
      },
      {
        label: 'Winning by Not Losing',
        icon: 'i-lucide-newspaper',
        to: 'https://winningbynotlosing.substack.com',
        target: '_blank',
        description: 'Explore our blog and market commentaries.',
      },
    ],
  },
  {
    label: 'Explore',
    icon: 'i-lucide-compass',
    slot: 'with-info' as const,
    children: [
      {
        label: 'SMAi Strategies',
        icon: 'i-lucide-bar-chart-2',
        to: '/strategies',
        description: 'Explore our Level 0 rules-based strategies that evaluate selected stocks and ETFs within a structured analytical framework.',
        info: 'Darwin can be used to manage the allocation across several stocks, strategies or money managers. Stocks compete with each other for allocation within a strategy and strategies compete with each other for allocation within a portfolio.\n\nHere are a few of the strategies that we "curated" for our platform. Each strategy is designed to be either aggressive, defensive or market-neutral and uses the set of stocks and ETF\'s they are assigned to manage funds. The strategies below include ones that were generated in-house and third-party strategies.',
      },
      {
        label: 'UMAi Portfolios',
        icon: 'i-lucide-briefcase',
        to: '/portfolios',
        description: 'Explore our Level 1 model portfolios that generate simulated allocations across SMAi strategies using predefined criteria.',
        info: 'Darwin can be used to manage the allocation across several stocks, strategies or money managers. Stocks compete with each other for allocation within a strategy and strategies compete with each other for allocation within a portfolio.\n\nHere are a few of the portfolios that we manage for our advisor clients. Each portfolio may contain the same strategies but are combined together differently to meet the target risk level of the portfolio.',
      },
      {
        label: 'Blind-folded Chimp',
        icon: 'i-emojione-monotone-monkey',
        to: '/blind-folded-chimp',
        description: 'Take the Blind-Folded Chimp simulation and explore how rule-based evaluation shapes hypothetical outcomes.',
        info: 'The Blind-Folded Chimp concept highlights that effective risk management can lead to success in investing, even with randomly selected stocks. It emphasizes that, like a blindfolded chimp throwing darts, managing risk is often more crucial than picking the "right" stocks.\n\nThis concept also addresses forward bias and curve-fitting, which can skew performance expectations. By testing models with random data (like the Blind-Folded Chimp test), we can ensure that the strategies remain resilient even under unpredictable conditions.',
      },
      // {
      //   label: 'Guru Committee (Beta)',
      //   icon: 'i-lucide-users',
      //   to: '/guru-committee',
      //   description: 'Explore model portfolios inspired by well-known investor philosophies, evaluated using a rules-based analytical framework.',
      //   info: 'Assemble your personalized committee of legendary investors. Their influence guides the selection of stocks and ETFs, which then compete within a Darwin strategy—bringing timeless wisdom into modern portfolio construction.',
      // },
      {
        label: 'Thor Adaptive Risk Dynamic ETF: THMR',
        icon: 'i-lucide-newspaper',
        to: 'https://winningbynotlosing.substack.com/p/academia-industry-making-adaptive',
        target: '_blank',
        description: 'The first Darwin powered ETF in collaboration with Academia at UT Austin, Thor and Ai Alpha',
      },
    ],
  },
  {
    label: 'Create',
    icon: 'i-lucide-wand-sparkles',
    children: [
      {
        label: 'Darwin',
        icon: 'i-lucide-cpu',
        to: '/darwin-latest',
        description: 'Use our quantitative portfolio coach to generate model-based strategies using predefined, rules-based criteria.',
      },
      {
        label: 'Elf (Beta)',
        icon: 'i-lucide-bot',
        to: '/elf',
        target: '_blank',
        description: 'Use our AI assistant to explore research insights and build model-based strategies within a structured framework.',
      },
    ],
  },
  {
    label: 'Implement',
    icon: 'i-lucide-rocket',
    children: [
      {
        label: 'AI Alpha',
        icon: 'i-lucide-trending-up',
        description: 'Distribution Partner (separate legal entity)',
        onSelect: onOpenAIAlphaDisclaimer,
      },
    ],
  },
  {
    label: 'About',
    icon: 'i-lucide-building-2',
    children: [
      { label: 'About Us', icon: 'i-lucide-users-round', to: '/about-us', description: 'Learn about our mission, team, and the philosophy behind MyStockDNA.' },
      { label: 'Partners', icon: 'i-lucide-handshake', to: '/partners', description: 'Explore our network of trusted partners and distribution channels.' },
      { label: 'Contact Us', icon: 'i-lucide-mail', to: '/contact-us', description: 'Get in touch with our team for support, inquiries, or collaboration.' },
    ],
  },
]

const profileMenuItems = computed(() => [
  ...(isLoggedIn.value
    ? [[{ type: 'label' as const, slot: 'account' as const, name: user.value?.name ?? '', email: user.value?.email }]]
    : []),
  [
    {
      label: 'Subscriptions',
      icon: 'i-lucide-layout-grid',
      onSelect: () => router.push('/subscriptions'),
    },
  ],
  [
    ...(!isLoggedIn.value ? [{ label: 'Login', icon: 'i-lucide-log-in', onSelect: showLoginForm }] : []),
    ...(isLoggedIn.value ? [{ label: 'Logout', icon: 'i-lucide-log-out', onSelect: logout }] : []),
  ],
])

const profileNavItems = computed(() => [
  {
    label: 'Subscriptions',
    icon: 'i-lucide-layout-grid',
    to: '/subscriptions',
  },
  ...(!isLoggedIn.value ? [{ label: 'Login', icon: 'i-lucide-log-in', onSelect: showLoginForm }] : []),
  ...(isLoggedIn.value ? [{ label: 'Logout', icon: 'i-lucide-log-out', onSelect: logout }] : []),
])
</script>
