<script setup lang="ts">
import { SubscriptionConfirmationModal } from '#components'

const props = withDefaults(defineProps<{
  user: object
  subscriptions: object[]
}>(), {})

const open = defineModel('open', { type: Boolean, required: true })
const emit = defineEmits(['refresh', 'close'])
const runtimeConfig = useRuntimeConfig()
const overlay = useOverlay()

const { currentTab, tabs } = useTabs([
  {
    id: 'groups',
    label: 'Groups',
    slot: 'groups',
  },
  {
    id: 'portfolios',
    label: 'Portfolios',
    slot: 'portfolios',
  },
  {
    id: 'strategies',
    label: 'Strategies',
    slot: 'strategies',
  },
  {
    id: 'darwin-portfolios',
    label: 'Darwin Portfolios',
    slot: 'darwin-portfolios',
  },
])

const L0_LISTING_ID = runtimeConfig.public.L0_LISTING_ID
const L1_LISTING_ID = runtimeConfig.public.L1_LISTING_ID

const isLoading = ref(false)
const selectedGroups = ref([])
const selectedDarwinGroups = ref([])
const selectedPortfolios = ref([])
const selectedStrategies = ref([])

const selectedItems = computed(() => {
  const _groups = selectedGroups.value.map((group: object) => (
    {
      player_id: group.id,
      player_type: 'group',
      name: group.name,
    }
  ))
  const _darwinGroups = selectedDarwinGroups.value.map((darwinGroup: object) => (
    {
      player_id: darwinGroup.id,
      player_type: 'darwin-portfolio-group',
      name: darwinGroup.name,
    }
  ))
  const _portfolios = selectedPortfolios.value.map((portfolio: object) => (
    {
      player_id: portfolio?.entity?.id,
      player_type: portfolio?.entity_type,
      name: portfolio.entity?.name,
    }
  ))
  const _strategies = selectedStrategies.value.map((strategy: object) => (
    {
      player_id: strategy?.entity?.id,
      player_type: strategy?.entity_type,
      name: strategy.entity?.name,
    }
  ))

  return [..._groups, ..._darwinGroups, ..._portfolios, ..._strategies]
})

const subscriptionConfirmationModal = overlay.create(SubscriptionConfirmationModal, {
  props: {
    user: props.user,
    subscriptions: selectedItems.value,
  },
})

const reset = () => {
  selectedGroups.value = []
  selectedDarwinGroups.value = []
  selectedPortfolios.value = []
  selectedStrategies.value = []
}

const onClose = (isSuccess: boolean = false) => {
  open.value = false
  reset()
  emit('close', isSuccess)
}

const onProceed = async () => {
  const isSuccess = await subscriptionConfirmationModal.open({
    user: props.user,
    subscriptions: selectedItems.value,
  })

  if (isSuccess) {
    emit('refresh')
    onClose(true)
  }
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Subscriptions"
    :close="{ onClick: () => onClose(false) }"
  >
    <template #body>
      <div>
        <UTabs
          v-model="currentTab"
          :items="tabs"
          variant="link"
        >
          <template #groups>
            <GroupSelectionList
              v-model:entities="selectedGroups"
            />
          </template>

          <template #portfolios>
            <EntitiesSelectionList
              v-model:entities="selectedPortfolios"
              :listing-id="Number(L1_LISTING_ID)"
            />
          </template>

          <template #strategies>
            <EntitiesSelectionList
              v-model:entities="selectedStrategies"
              :listing-id="Number(L0_LISTING_ID)"
            />
          </template>

          <template #darwin-portfolios>
            <DarwinGroupSelectionList
              v-model:entities="selectedDarwinGroups"
            />
          </template>
        </UTabs>
      </div>
    </template>

    <template #footer>
      <div class="w-full flex justify-between items-center">
        <span
          class="text-xs text-dimmed"
        >{{ selectedItems.length }} Items Selected</span>

        <div class="space-x-4">
          <UButton
            color="neutral"
            label="Cancel"
            @click="() => onClose(false)"
          />
          <UButton
            label="Proceed"
            :loading="isLoading"
            :disabled="selectedItems.length < 1"
            @click="onProceed"
          />
        </div>
      </div>
    </template>
  </UModal>
</template>
