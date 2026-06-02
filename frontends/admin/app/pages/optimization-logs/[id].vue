<script setup lang="ts">
const route = useRoute()

const { data: optimizationLogs, status, refresh } = useResource(`/optimization-logs/${route?.params?.id}`)
useBreadcrumb(computed(() => [
  { label: 'Optimization Logs', to: '/optimization-logs' },
  { label: String(optimizationLogs.value?.id ?? '') },
]))

const columns = [

  {
    accessorKey: 'name',
    header: 'Name',
  },
  {
    accessorKey: 'type',
    header: 'Type',
  },
  {
    accessorKey: 'min',
    header: 'Min %',
    cell: ({ row }) => h('span', {
      innerHTML: `${row.original?.min} %`,
    }),
  },
  {
    accessorKey: 'max',
    header: 'Max %',
  },
]

const columnPinning = ref({
  left: ['name'],
  right: ['min', 'max'],
})

const nameFormat = (name) => {
  return String(name).replaceAll('_', ' ')
}
</script>

<template>
  <UContainer>
    <div class="flex justify-between items-center">
      <h2 class="font-bold text-3xl">
        Optimization Details
      </h2>
    </div>

    <div class="mt-8">
      <h3 class="font-bold text-2xl">
        Configuration
      </h3>
      <div class="mt-4 grid grid-cols-4 gap-4">
        <p
          v-for="(item, index) in optimizationLogs?.configuration?.configuration"
          :key="index"
          class=""
        >
          <strong class="capitalize">{{ nameFormat(index) }}: </strong> <span>{{ item }}</span>
        </p>
      </div>
    </div>

    <div class="mt-8">
      <h3 class="font-bold text-2xl">
        Players
      </h3>

      <UTable
        :column-pinning="columnPinning"
        sticky
        :class="{ 'opacity-30': status === 'pending' }"
        :data="optimizationLogs?.configuration?.players"
        :columns="columns"
      />
    </div>

    <div class="mt-8">
      <h3 class="font-bold text-2xl">
        Assets
      </h3>

      <UTable
        :column-pinning="columnPinning"
        sticky
        :class="{ 'opacity-30': status === 'pending' }"
        :data="optimizationLogs?.configuration?.assets"
        :columns="columns"
      />
    </div>
  </UContainer>
</template>
