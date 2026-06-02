<script setup lang="ts">
useBreadcrumb([{ label: 'Trading Sessions' }])

const { currentTab, tabs } = useTabs([
  {
    id: 'session-logs',
    label: 'Session Logs',
    icon: 'i-lucide-history',
    slot: 'session-logs',
    isPermanent: true,
  },
  {
    id: 'active-sessions',
    label: 'Active Sessions',
    icon: 'i-lucide-activity',
    slot: 'active-sessions',
    isPermanent: true,
  },
])
</script>

<template>
  <UContainer class="py-4">
    <h1 class="font-bold text-3xl">
      Trading Sessions
    </h1>

    <UTabs
      v-model="currentTab"
      :items="tabs"
      variant="link"
      :ui="{ root: 'mt-6', content: 'py-4' }"
    >
      <template #session-logs>
        <SessionLogsTab />
      </template>

      <template #active-sessions>
        <ActiveSessionsTab />
      </template>
    </UTabs>
  </UContainer>
</template>
