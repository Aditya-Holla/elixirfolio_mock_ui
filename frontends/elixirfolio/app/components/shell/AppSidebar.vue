<script setup lang="ts">
const route = useRoute()
const { user } = useAuth()

const nav = [
  { label: 'Build your team', to: '/build', icon: 'i-lucide-users' },
  { label: 'Hall of Fame', to: '/hall-of-fame', icon: 'i-lucide-trophy' },
  { label: 'Portfolio', to: '/portfolio', icon: 'i-lucide-line-chart' },
  { label: 'Coach activity', to: '/coach-activity', icon: 'i-lucide-activity' },
  { label: 'Settings', to: '/settings', icon: 'i-lucide-settings' },
]

const isActive = (to: string) => route.path === to || route.path.startsWith(to + '/')
</script>

<template>
  <aside class="flex w-[260px] shrink-0 flex-col bg-forest text-white/90">
    <!-- Logo: a sage mark plus the wordmark in Fraunces -->
    <NuxtLink
      to="/build"
      class="flex items-center gap-2.5 px-6 py-6"
    >
      <span class="flex size-8 items-center justify-center rounded-lg bg-sage/90">
        <svg
          viewBox="0 0 24 24"
          class="size-5 text-forest"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
        >
          <path d="M12 20V10" />
          <path d="M12 10c0-3 2-5 6-5 0 4-3 6-6 5Z" />
          <path d="M12 14c0-2.5-1.7-4-5-4 0 3 2.5 4.5 5 4Z" />
        </svg>
      </span>
      <span class="font-display text-xl font-medium tracking-tight text-white">ElixirFolio</span>
    </NuxtLink>

    <nav class="mt-2 flex-1 space-y-1 px-3">
      <NuxtLink
        v-for="item in nav"
        :key="item.to"
        :to="item.to"
        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[15px] transition-colors"
        :class="isActive(item.to)
          ? 'bg-sage/20 text-white font-medium'
          : 'text-white/70 hover:bg-white/5 hover:text-white'"
      >
        <span
          :class="[item.icon, 'size-[18px]', isActive(item.to) ? 'text-sage' : 'text-white/60']"
        />
        {{ item.label }}
      </NuxtLink>
    </nav>

    <!-- User block pinned to the bottom, showing the plan -->
    <div class="border-t border-white/10 px-4 py-4">
      <div class="flex items-center gap-3">
        <span class="flex size-9 items-center justify-center rounded-full bg-forest-2 text-sm font-medium text-sage">
          {{ (user?.name || user?.email || 'You').slice(0, 1).toUpperCase() }}
        </span>
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-medium text-white">
            {{ user?.name || 'Your account' }}
          </p>
          <p class="truncate text-xs text-white/50">
            ElixirFolio, 14.99 per month
          </p>
        </div>
      </div>
    </div>
  </aside>
</template>
