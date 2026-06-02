<script setup lang="ts">
const links: SidebarLink[] = [
  {
    label: 'Dashboard',
    icon: 'i-lucide-home',
    to: '/dashboard',
  },
  {
    label: 'Groups',
    icon: 'i-lucide-layout-grid',
    to: '/groups',
  },
  {
    label: 'Users',
    icon: 'i-lucide-user',
    to: '/users',
  },
  {
    label: 'News Letter Subscriptions',
    icon: 'i-lucide-mails',
    to: '/news-letter-subscriptions',
  },
  {
    label: 'Optimization Logs',
    icon: 'i-lucide-flask-conical',
    to: '/optimization-logs',
  },
  {
    label: 'Automation Jobs',
    icon: 'i-lucide-workflow',
    to: '/automation-job-logs',
  },
  {
    label: 'Trading Sessions',
    icon: 'i-lucide-activity',
    to: '/trading-sessions',
  },
]

const footerLinks: SidebarLink[] = [
  {
    label: 'Settings',
    icon: 'i-lucide-settings',
    to: '/settings',
  },
]

const isSidebarExpanded = ref(false)
</script>

<template>
  <div class="flex">
    <AppSidebar
      v-model="isSidebarExpanded"
      :links="links"
      :footer-links="footerLinks"
      class="fixed left-0 h-screen bg-(--ui-bg-sidebar) z-50 transition-all duration-150"
      :class="isSidebarExpanded ? 'w-(--ui-sidebar-expanded-width)' : 'w-(--ui-sidebar-collapsed-width)'"
    />

    <div
      class="min-h-screen flex-1 transition-all duration-150"
      :class="isSidebarExpanded ? 'ml-(--ui-sidebar-expanded-width)' : 'ml-(--ui-sidebar-collapsed-width)'"
    >
      <DashboardNavbar
        :is-sidebar-expanded="isSidebarExpanded"
        class="sticky top-0 left-0 z-10 backdrop-blur-lg"
      />

      <main
        class="h-[calc(100vh-4rem)] flex"
        :class="isSidebarExpanded ? 'w-[calc(100vw-var(--ui-sidebar-expanded-width))]' : 'w-[calc(100vw-var(--ui-sidebar-collapsed-width))]'"
      >
        <slot />
      </main>
    </div>
  </div>
</template>

<style scoped>

</style>
