<script setup lang="ts">
import { GroupSelectionModal } from '#components'

const route = useRoute()
const router = useRouter()
const overlay = useOverlay()

const { data: user, status, refresh } = useResource(`/users/${route?.params?.id}`)

useBreadcrumb(computed(() => [
  { label: 'Users', to: '/users' },
  { label: user.value?.name ?? '' },
]))

const groupSelectionModal = overlay.create(GroupSelectionModal, {
  props: {
    user: user.value,
  },
})

const { currentTab, tabs } = useTabs([
  {
    id: 'groups',
    label: 'Groups',
    icon: 'i-lucide-list',
    slot: 'groups',
    isPermanent: true,
  },
  {
    id: 'subscriptions',
    label: 'Subscriptions',
    icon: 'i-lucide-mailbox',
    slot: 'subscriptions',
    isPermanent: true,
  },
  {
    id: 'settings',
    label: 'Settings',
    icon: 'i-lucide-settings',
    slot: 'settings',
    isPermanent: true,
  },
])

const GroupColumns: TableColumn<T>[] = [
  {
    accessorKey: 'name',
    header: 'Name',
  },
  {
    accessorKey: 'group_entities',
    header: () => h('div', { class: 'text-right' }, 'No. of Entities'),
    cell: ({ row }) => {
      const value = Array(...row.getValue('group_entities')).length
      return h('div', { class: 'text-right font-medium' }, value)
    },
  },
]

const columnPinning = ref({
  left: ['player_id'],
  right: [],
})

const onAddGroups = async () => {
  const isSuccess = await groupSelectionModal.open({
    user: user.value,
  })

  if (isSuccess) {
    refresh()
  }
}

const onSelectGroup = (_e: Event, row: any) => {
  const rowData = row?.original
  router.push(`/groups/${rowData?.id}`)
}
</script>

<template>
  <UContainer>
    <div class="flex justify-between items-center">
      <h2 class="font-bold text-3xl">
        {{ user?.name }}
      </h2>
    </div>

    <div class="mt-8">
      <span class="font-bold">Email:</span> <span>{{ user?.email }}</span>
    </div>

    <UTabs
      v-model="currentTab"
      :items="tabs"
      variant="link"
      :ui="{ root: 'mt-8', content: 'py-4' }"
    >
      <template #groups>
        <div>
          <UButton
            label="Add Groups"
            color="neutral"
            variant="subtle"
            class=""
            @click.stop="onAddGroups"
          />
          <UTable
            :column-pinning="columnPinning"
            sticky
            :class="{ 'opacity-30': status === 'pending' }"
            :data="user?.groups"
            :columns="GroupColumns"
            class="mt-4"
            @select="onSelectGroup"
          />
        </div>
      </template>

      <template #subscriptions>
        <UserSubscriptionList
          :user="user"
        />
      </template>
      <template #settings>
        <UserSettings
          :user="user"
          @refresh="refresh"
        />
      </template>
    </UTabs>
  </UContainer>
</template>
