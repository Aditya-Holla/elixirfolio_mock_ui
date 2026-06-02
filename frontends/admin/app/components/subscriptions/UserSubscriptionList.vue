<script setup lang="ts">
import type { DropdownMenuItem, TableColumn } from '@nuxt/ui'
import { DeleteModal, SubscriptionDetailModal } from '#components'

const props = withDefaults(defineProps<{
  user: object
}>(), {})

const UButton = resolveComponent('UButton')
const UDropdownMenu = resolveComponent('UDropdownMenu')
const NuxtLink = resolveComponent('NuxtLink')
const userSubscriptionsTable = useTemplateRef('userSubscriptionsTableRef')
const userSubscriptionsAppTable = useTemplateRef('userSubscriptionsAppTable')
const overlay = useOverlay()
const toast = useToast()

const deleteModal = overlay.create(DeleteModal, {
  props: {
    title: 'Delete Subscription',
  },
})

const storeAllocationModal = overlay.create(DeleteModal, {
  props: {
    title: 'Store Allocation',
    message: 'Are you sure you want to store allocation for the selected subscriptions?',
    buttonLabel: 'Store',
    buttonIcon: 'i-lucide-save',
  },
})

const subscriptionDetailModal = overlay.create(SubscriptionDetailModal)

const columnPinning = ref({
  left: ['select', 'player_id'],
  right: ['actions'],
})

const isSubscriptionModalOpened = ref(false)
const isMailConfirmationModalOpened = ref(false)
const isSubscriptionStoreAllocationModalOpened = ref(false)
const isReportDownloading = ref(false)
const isSendingMail = ref(false)
const defaultEmails = computed(() => props.user?.email ? [props.user.email] : [])
const recipientEmails = ref<string[]>([...defaultEmails.value])
const emailInput = ref('')
const emailInputError = ref('')

const isValidEmail = (email: string) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)

const addEmail = () => {
  const email = emailInput.value.trim().replace(/,$/, '')
  if (!email) return

  if (!isValidEmail(email)) {
    emailInputError.value = 'Invalid email address.'
    return
  }

  if (recipientEmails.value.includes(email)) {
    emailInputError.value = 'Email already added.'
    return
  }

  emailInputError.value = ''
  recipientEmails.value.push(email)
  emailInput.value = ''
}

const removeEmail = (index: number) => {
  recipientEmails.value.splice(index, 1)
}

const onEmailInputKeydown = (e: KeyboardEvent) => {
  if (e.key === 'Enter' || e.key === ',') {
    e.preventDefault()
    addEmail()
  }
  if (e.key === 'Backspace' && emailInput.value === '' && recipientEmails.value.length > 0) {
    recipientEmails.value.pop()
  }
}

const resetMailModal = () => {
  recipientEmails.value = [...defaultEmails.value]
  emailInput.value = ''
  emailInputError.value = ''
  isMailConfirmationModalOpened.value = false
}

const comparator = (row: object, selectedItem: object) => {
  return row?.original?.id == selectedItem?.id
}

const { rowSelection, selectedItems, deSelectAll } = useTableSelector(userSubscriptionsTable, comparator)

const options = {
  params: {
  },
  filters: {
    term: '',
  },
}

const onRefresh = () => {
  userSubscriptionsAppTable.value?.refresh()

  if (selectedItems.value.length > 0) {
    deSelectAll()
  }
}

const isStoringAllocation = ref(false)

const onStoreAllocation = async () => {
  const isConfirmed = await storeAllocationModal.open()

  if (!isConfirmed) {
    return
  }

  const ids = selectedItems.value.map(subscription => subscription?.id)
  isStoringAllocation.value = true

  try {
    const { error } = await usePost(`/users/${props.user.id}/subscriptions/store-allocations`, { player_subscription_id: ids })

    if (error) {
      throw new Error(error?.message)
    }

    toast.add({ title: 'Success', description: 'Allocation stored successfully.', color: 'success' })
  }
  catch {
    toast.add({ title: 'Error', description: 'Failed to store allocation.', color: 'error' })
  }
  finally {
    isStoringAllocation.value = false
  }
}

const onDelete = async (subscriptionIds: number[]) => {
  const isConfirmed = await deleteModal.open()

  if (!isConfirmed) {
    return
  }

  try {
    const { error } = await useDelete(`/users/${props.user.id}/subscriptions`, { ids: subscriptionIds })

    if (error) {
      throw new Error(error?.message)
    }
  }
  catch {
    toast.add({ title: 'Error', description: 'Failed to delete the subscription.', color: 'error' })
    return
  }

  onRefresh()
  toast.add({ title: 'Success', description: 'Subscription deleted.', color: 'success' })
}

const getActionItems = (row): DropdownMenuItem[] => {
  return [
    {
      type: 'label',
      label: 'Actions',
    },
    {
      type: 'separator',
    },
    {
      label: 'Delete',
      color: 'error',
      icon: 'i-lucide-trash',
      onSelect() {
        onDelete([row.original?.id])
      },
    },
  ]
}

const actionList = (row) => {
  return h(
    UDropdownMenu,
    {
      'content': {
        align: 'end',
      },
      'items': getActionItems(row),
      'aria-label': 'Actions dropdown',
    },
    () =>
      h(UButton, {
        'icon': 'i-lucide-ellipsis-vertical',
        'color': 'neutral',
        'variant': 'ghost',
        'class': 'ml-auto',
        'size': 'xs',
        'aria-label': 'Actions dropdown',
      }),
  )
}

const columns: TableColumn<T>[] = [
  useSelectColumn(),
  {
    accessorKey: 'player_id',
    header: 'ID',
  },
  {
    accessorKey: 'player_name',
    header: 'Name',
  },
  {
    accessorKey: 'player_type',
    header: 'Type',
  },
  {
    accessorKey: 'group.name',
    header: 'Via',
    cell: ({ row }) => {
      const group = row?.original?.group
      return h(
        NuxtLink,
        { class: 'text-blue-500 hover:text-blue-700',
          to: `/groups/${group?.id}`,
          innerHTML: group?.name,
        },
      )
    },
  },
  {
    accessorKey: 'configuration.amount',
    header: () => h('div', { class: 'text-right' }, 'Amount'),
    cell: ({ row }) => {
      const amount = Number.parseFloat(row?.original?.configuration?.amount)

      const formatted = new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
      }).format(amount)

      return h('div', { class: 'text-right font-medium' }, Number.isNaN(amount) ? '-' : formatted)
    },
  },
  {
    accessorKey: 'configuration.cash_percentage',
    header: () => h('div', { class: 'text-right' }, 'Cash %'),
    cell: ({ row }) => {
      const cashPercentage = Number.parseFloat(row?.original?.configuration?.cash_percentage)
      return h('div', { class: 'text-right font-medium' }, Number.isNaN(cashPercentage) ? '-' : cashPercentage)
    },
  },
  {
    id: 'actions',
    cell: ({ row }) => {
      return h(
        'div',
        { class: 'text-right space-x-2' },
        [
          h(UButton, {
            icon: 'i-lucide-eye',
            color: 'neutral',
            variant: 'ghost',
            class: 'ml-auto',
            size: 'xs',
            onClick: () => {
              subscriptionDetailModal.open({
                user: props.user,
                subscription: row?.original,
              })
            },
          }),
          actionList(row),
        ],
      )
    },
  },
]

const dropDownOptions = computed(() => [
  {
    label: 'Store Allocation',
    icon: 'i-lucide-save',
    loading: isStoringAllocation.value,
    onSelect: () => onStoreAllocation(),
  },
  {
    label: 'Delete',
    icon: 'i-lucide-trash',
    color: 'error',
    onSelect: () => {
      const ids = selectedItems.value.map(subscription => subscription?.id)
      onDelete(ids)
    },
  },
])

const downloadFile = (filename: string, fileContent: Blob) => {
  const downloadURL = window.URL.createObjectURL(fileContent)

  const link = document.createElement('a')
  link.style.display = 'none'
  link.href = downloadURL
  link.download = filename
  link.click()
  link.remove()

  window.URL.revokeObjectURL(downloadURL)
}

const onDownload = async (level: string, realTime: boolean = false) => {
  isReportDownloading.value = true
  const URLs = {
    'level-0': `/users/${props.user.id}/player-subscriptions-allocations/level-0`,
    'level-1': `/users/${props.user.id}/player-subscriptions-allocations/level-1`,
  }
  let filename: string | undefined = 'player-subscriptions-allocations'
  toast.add({ title: 'Generating Report', description: 'Please wait while we prepare the allocation report.', color: 'info' })
  const { error, data } = await usePost(URLs[level], { format: 'csv', real_time: realTime }, {
    onResponse: (event) => {
      const response: Response = event.response
      const contentDisposition: string | null = response.headers.get('content-disposition')
      if (contentDisposition) {
        const _contentDisposition: string[] = contentDisposition.split(';')

        if (_contentDisposition.length > 0) {
          filename = _contentDisposition[1]?.split('filename=')[1]?.replaceAll('"', '')
        }
      }
    },
  }) as any

  isReportDownloading.value = false

  if (error) {
    toast.add({ title: 'Error', description: 'Failed to download', color: 'error' })
    return
  }

  if (data?.constructor == Blob) {
    downloadFile(filename, data)
  }

  if (data?.constructor == String) {
    const blob = new Blob([data], { type: 'text/csv' })
    downloadFile(filename, blob)
  }
}

const downloadOptions = ref([
  {
    label: 'Level 0 RealTime Allocation',
    onSelect: () => onDownload('level-0', true),
  },
  {
    label: 'Level 0 Cached Allocation',
    onSelect: () => onDownload('level-0'),
  },
  {
    label: 'Level 1 RealTime Allocation',
    onSelect: () => onDownload('level-1', true),
  },
  {
    label: 'Level 1 Cached Allocation',
    onSelect: () => onDownload('level-1'),
  },
])

const onSendMail = async () => {
  const players = selectedItems.value.map(subscription => ({ player_id: subscription?.player_id, player_type: subscription?.player_type }))

  if (recipientEmails.value.length === 0) {
    return
  }

  isSendingMail.value = true

  const { error } = await usePost(`/users/${props.user.id}/send-allocations-email`, { emails: recipientEmails.value, players })

  isSendingMail.value = false

  if (error) {
    toast.add({ title: 'Error', description: 'Failed to send the Mail.', color: 'error' })
    return
  }

  toast.add({ title: 'Sent', description: 'Mail sent successfully.', color: 'success' })

  resetMailModal()
}
</script>

<template>
  <div>
    <AppTable
      ref="userSubscriptionsAppTable"
      :uri="`/users/${user.id}/subscriptions`"
      is-hide-filters
      :options="options"
      disable-search
    >
      <template #list-view="{ data, loading, status }">
        <UTable
          ref="userSubscriptionsTableRef"
          v-model:row-selection="rowSelection"
          :column-pinning="columnPinning"
          :loading="loading"
          sticky
          :class="{ 'opacity-30': status === 'pending' }"
          :data="data"
          :columns="columns"
        />
      </template>

      <template #actions="{ loading }">
        <div class="flex w-full justify-between">
          <UButton
            label="Add Subscriptions"
            color="neutral"
            variant="subtle"
            icon="i-lucide-plus"
            @click.stop="isSubscriptionModalOpened = true"
          />
          <div class="flex space-x-4">
            <UDropdownMenu
              v-if="selectedItems.length > 0"
              :items="dropDownOptions"
            >
              <UButton
                label="Bulk Actions"
                variant="outline"
              />
            </UDropdownMenu>

            <UTooltip text="Store Allocation">
              <UButton
                color="neutral"
                variant="ghost"
                icon="i-lucide-file-symlink"
                @click.stop="isSubscriptionStoreAllocationModalOpened=true"
              />
            </UTooltip>
            <UTooltip text="Refresh">
              <UButton
                color="neutral"
                variant="ghost"
                icon="i-lucide-refresh-cw"
                :loading="loading"
                loading-icon="i-lucide-refresh-cw"
                @click.stop="onRefresh"
              />
            </UTooltip>

            <UTooltip text="Send mail">
              <UButton
                color="neutral"
                variant="ghost"
                icon="i-lucide-send"
                :disabled="selectedItems.length < 1"
                @click.stop="isMailConfirmationModalOpened=true"
              />
            </UTooltip>

            <UTooltip text="Download player allocation report on the csv file.">
              <UDropdownMenu
                :items="downloadOptions"
              >
                <UButton
                  :loading="isReportDownloading"
                  color="neutral"
                  variant="ghost"
                  icon="i-lucide-download"
                />
              </UDropdownMenu>
            </UTooltip>
          </div>
        </div>
      </template>
    </AppTable>

    <SubscriptionModal
      v-model:open="isSubscriptionModalOpened"
      fullscreen
      :subscriptions="[]"
      :user="user"
      @refresh="onRefresh"
    />

    <UModal
      v-model:open="isMailConfirmationModalOpened"
      title="Send Allocation Email"
      description="Player allocations will be sent to the following email addresses."
      :ui="{ footer: 'justify-end' }"
      @update:open="(val) => { if (!val) resetMailModal() }"
    >
      <template #body>
        <UFormField
          label="Recipients"
          :error="emailInputError"
        >
          <div class="flex flex-wrap items-center gap-1.5 w-full rounded-md border border-default bg-default px-2.5 py-2 focus-within:ring-2 focus-within:ring-primary transition-shadow">
            <UBadge
              v-for="(email, index) in recipientEmails"
              :key="email"
              color="neutral"
              variant="subtle"
              size="lg"
              class="gap-1"
            >
              {{ email }}
              <UIcon
                name="i-lucide-x"
                class="size-3 cursor-pointer hover:text-red-500"
                @click="removeEmail(index)"
              />
            </UBadge>
            <input
              v-model="emailInput"
              type="email"
              placeholder="Type an email and press Enter"
              class="flex-1 min-w-[180px] bg-transparent outline-none text-sm text-default placeholder:text-dimmed"
              @keydown="onEmailInputKeydown"
              @blur="addEmail"
            >
          </div>
        </UFormField>
      </template>

      <template #footer>
        <UButton
          label="Cancel"
          color="neutral"
          variant="outline"
          @click="resetMailModal"
        />
        <UButton
          label="Send"
          color="info"
          :loading="isSendingMail"
          :disabled="recipientEmails.length === 0"
          @click="onSendMail"
        />
      </template>
    </UModal>

    <SubscriptionStoreAllocationModal
      v-model:open="isSubscriptionStoreAllocationModalOpened"
      :user="user"
      @done="onRefresh"
    />
  </div>
</template>
