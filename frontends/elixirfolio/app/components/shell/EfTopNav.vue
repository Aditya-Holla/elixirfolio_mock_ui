<script setup lang="ts">
// The v0.6 top navigation. The links follow the three-cadence methodology:
// Inspo (your scouting list / draft room), Roster (the live team), Rebalance
// (Coach Darwin's monthly tune-up), plus Hall of Fame. The team block on the
// right links to Settings.
const route = useRoute()
const { user } = useAuth()

const nav = [
  { label: 'Draft', to: '/draft' },
  { label: 'Build your team', to: '/build' },
  { label: 'Risk profile', to: '/risk' },
  { label: 'Your team', to: '/portfolio' },
  { label: 'Annual review', to: '/annual-review' },
  { label: 'Hall of Fame', to: '/hall-of-fame' },
]

const isActive = (to: string) => route.path === to || route.path.startsWith(to + '/')

const teamLabel = computed(() => {
  const name = user.value?.name?.split(' ')[0]
  return name ? `${name}'s team` : 'Your team'
})
const initial = computed(() => (user.value?.name || user.value?.email || 'Y').slice(0, 1).toUpperCase())
</script>

<template>
  <header class="sticky top-0 z-30 border-b border-hairline bg-card/90 backdrop-blur">
    <div class="mx-auto flex h-16 w-full max-w-[1760px] items-center gap-8 px-8">
      <NuxtLink to="/build">
        <EfLogo />
      </NuxtLink>

      <nav class="flex h-full items-center gap-6">
        <NuxtLink
          v-for="item in nav"
          :key="item.to"
          :to="item.to"
          class="relative flex h-full items-center text-[15px] transition-colors"
          :class="isActive(item.to) ? 'font-medium text-ink' : 'text-soft hover:text-ink'"
        >
          {{ item.label }}
          <span
            v-if="isActive(item.to)"
            class="absolute inset-x-0 -bottom-px h-0.5 rounded-full bg-sage"
          />
        </NuxtLink>
      </nav>

      <NuxtLink
        to="/settings"
        class="ml-auto flex items-center gap-2.5"
      >
        <span class="ef-label hidden sm:block">{{ teamLabel }}</span>
        <span class="flex size-9 items-center justify-center rounded-full bg-sage text-sm font-semibold text-white">
          {{ initial }}
        </span>
      </NuxtLink>
    </div>
  </header>
</template>
