<script setup lang="ts">
interface Custodian {
  id: number
  name: string
  slug: string
}

const props = defineProps<{ open: boolean, isAdmin?: boolean }>()
const emit = defineEmits<{
  select: [custodian: Custodian]
  close: []
}>()

// Slugs only visible to admins
const adminOnlySlugs = ['alpaca-paper']

const { data, pending } = useResource('/custodians')
const allCustodians = computed<Custodian[]>(() => (data.value as Custodian[] | null) ?? [])
const custodians = computed<Custodian[]>(() =>
  props.isAdmin
    ? allCustodians.value
    : allCustodians.value.filter(c => !adminOnlySlugs.includes(c.slug)),
)

const logoMap: Record<string, string> = {
  'interactive-broker': '/custodians/interactive_brokers.svg',
  'alpaca': '/custodians/alpaca.png',
  'alpaca-paper': '/custodians/alpaca.png',
}
</script>

<template>
  <UModal
    :open="open"
    :ui="{ body: 'sm:max-w-md' }"
    @update:open="(val) => !val && emit('close')"
  >
    <template #content>
      <div class="p-6">
        <!-- Header -->
        <div class="flex items-start gap-4 mb-5">
          <div class="shrink-0 w-11 h-11 rounded-full bg-primary/10 flex items-center justify-center">
            <UIcon
              name="i-lucide-plug"
              class="size-5 text-primary"
            />
          </div>
          <div>
            <h2 class="text-base font-semibold text-highlighted">
              Select Custodian
            </h2>
            <p class="text-xs text-muted mt-0.5">
              Choose a broker to connect your account
            </p>
          </div>
        </div>

        <div class="h-px bg-border mb-5" />

        <!-- Loading -->
        <div
          v-if="pending"
          class="grid grid-cols-2 gap-3"
        >
          <div
            v-for="i in 2"
            :key="i"
            class="h-36 rounded-xl bg-border animate-pulse"
          />
        </div>

        <!-- Custodian Cards -->
        <div
          v-else
          class="grid grid-cols-2 gap-3"
        >
          <button
            v-for="custodian in custodians"
            :key="custodian.id"
            class="group flex flex-col items-center gap-3 p-4 rounded-xl border border-default bg-elevated hover:border-(--ui-primary)/50 hover:bg-(--ui-primary)/5 transition-all duration-200 cursor-pointer"
            @click="emit('select', custodian)"
          >
            <div class="w-full h-12 rounded-xl bg-white flex items-center justify-center shadow-sm border border-default overflow-hidden px-3">
              <img
                v-if="logoMap[custodian.slug]"
                :src="logoMap[custodian.slug]"
                :alt="custodian.name"
                class="h-8 w-auto object-contain"
              >
              <UIcon
                v-else
                name="i-lucide-building-2"
                class="size-6 text-muted"
              />
            </div>

            <div class="text-center">
              <p class="text-sm font-semibold text-highlighted leading-tight">
                {{ custodian.name }}
              </p>
            </div>

            <div class="flex items-center gap-1 text-[10px] font-medium text-primary opacity-0 group-hover:opacity-100 transition-opacity duration-200">
              Connect
              <UIcon
                name="i-lucide-arrow-right"
                class="size-3"
              />
            </div>
          </button>
        </div>
      </div>
    </template>
  </UModal>
</template>
