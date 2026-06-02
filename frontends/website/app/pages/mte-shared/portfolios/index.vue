<template>
  <NuxtLayout name="mte-shared">
    <div class="container flex-1 py-4 text-sm">
      <PortfolioBody
        v-model:view-type="viewType"
        class="mt-4"
        disable-view-switching
        disable-pagination
        disable-search
      >
        <div v-if="!pending">
          <PortfoliosList
            v-for="listing in orderedListings"
            :key="listing.id"
            v-model:view-type="viewType"
            :title="listing.name"
            :listing-id="listing.id"
            :name-transformer="nameTransformer"
            disable-search
            disable-pagination
            disable-view-switching
            class="mt-8"
            @select="navigateTo(`${route.path}/${$event?.id}`)"
          />
        </div>
      </PortfolioBody>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
definePageMeta({
  layout: false,
})

const route = useRoute()
const runtimeConfig = useRuntimeConfig()

const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL
const viewType = ref('1')

const nameTransformer = (portfolio: object) => {
  return portfolio?.name?.replace('M - ', '')
}

const { data: _data, pending } = useResourceCollection(`${MTE_BASE_URL}/vendors/1/listings`)
const listings = computed(() => _data.value?.data ?? [])

const orderedListings = computed(() => {
  const ids = [2, 1, 3]

  return ids.map(id => listings.value.find(item => item?.id === id)).filter(listing => listing !== undefined || listing !== null)
})
</script>
