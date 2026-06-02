<script setup lang="ts">
import { DarwinGroupSelectionModal, EntitiesSelectionModal, UserSelectionModal } from '#components'

const route = useRoute()
const router = useRouter()
const overlay = useOverlay()

const { data, status, loading, refresh } = useResourceCollection(`/groups/${route?.params?.id}`)

const group = computed(() => data.value?.data || {})

useBreadcrumb(computed(() => [
  { label: 'Groups', to: '/groups' },
  { label: group.value?.name ?? '' },
]))

const userSelectionModal = overlay.create(UserSelectionModal, {
  props: { group: group.value },
})

const darwinGroupSelectionModal = overlay.create(DarwinGroupSelectionModal, {
  props: { group: group.value },
})

const entitiesSelectionModal = overlay.create(EntitiesSelectionModal, {
  props: { group: group.value },
})

const { currentTab, tabs } = useTabs([
  {
    id: 'entities',
    label: 'Entities',
    icon: 'i-lucide-list',
    slot: 'entities',
    isPermanent: true,
  },
  {
    id: 'users',
    label: 'Users',
    icon: 'i-lucide-user',
    slot: 'users',
    isPermanent: true,
  },
])

const columns: TableColumn<T>[] = [
  {
    accessorKey: 'entity_id',
    header: 'ID',
  },
  {
    accessorKey: 'name',
    header: 'Name',
  },
  {
    accessorKey: 'entity_type',
    header: 'Type',
    cell: ({ row }) => {
      const formatted = String(row.getValue('entity_type')).replaceAll('-', ' ')
      return h('span', { class: 'font-medium capitalize' }, formatted)
    },
  },
]

const userColumns: TableColumn<T>[] = [
  {
    accessorKey: 'name',
    header: 'Name',
  },
  {
    accessorKey: 'email',
    header: 'Email',
  },
]

const columnPinning = ref({
  left: ['entity_id'],
  right: [],
})

const onAddUsers = async () => {
  const isSuccess = await userSelectionModal.open({
    group: group.value,
  })

  if (isSuccess) {
    refresh()
  }
}

const onAddDarwinGroups = async () => {
  const isSuccess = await darwinGroupSelectionModal.open({
    group: group.value,
  })

  if (isSuccess) {
    refresh()
  }
}

const onAddEntities = async () => {
  const isSuccess = await entitiesSelectionModal.open({
    group: group.value,
  })

  if (isSuccess) {
    refresh()
  }
}

const onSelectUser = (_e: Event, row: any) => {
  const rowData = row?.original
  router.push(`/users/${rowData?.id}`)
}
</script>

<template>
  <UContainer>
    <div class="flex justify-between items-center">
      <h2 class="font-bold text-3xl">
        {{ group?.name }}
      </h2>
    </div>

    <UTabs
      v-model="currentTab"
      :items="tabs"
      variant="link"
      class="mt-8"
      :ui="{ content: 'py-4' }"
    >
      <template #entities>
        <div>
          <div class="space-x-4">
            <UButton
              label="Add Entities"
              color="neutral"
              variant="subtle"
              @click.stop="onAddEntities"
            />

            <UButton
              label="Add Darwin Portfolio"
              color="neutral"
              variant="subtle"
              @click.stop="onAddDarwinGroups"
            />
          </div>
          <UTable
            :column-pinning="columnPinning"
            :loading="loading"
            sticky
            :class="{ 'opacity-30': status === 'pending' }"
            :data="group?.group_entities"
            :columns="columns"
            class="mt-4"
          />
        </div>
      </template>
      <template #users>
        <div>
          <div class="space-x-4">
            <UButton
              label="Add Users"
              color="neutral"
              variant="subtle"
              @click.stop="onAddUsers"
            />
          </div>
          <UTable
            :column-pinning="columnPinning"
            :loading="loading"
            sticky
            :class="{ 'opacity-30': status === 'pending' }"
            :data="group?.users"
            :columns="userColumns"
            class="mt-4"
            @select="onSelectUser"
          />
        </div>
      </template>
    </UTabs>
  </UContainer>
</template>
