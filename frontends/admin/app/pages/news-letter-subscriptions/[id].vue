<script setup lang="ts">
const route = useRoute()

const { data: newsLetter, status, refresh } = useResource(`/news-letter-subscriptions/${route?.params?.id}`)
useBreadcrumb(computed(() => [
  { label: 'News Letter Subscriptions', to: '/news-letter-subscriptions' },
  { label: newsLetter.value?.email ?? '' },
]))
</script>

<template>
  <UContainer>
    <div class="flex justify-between items-center">
      <h2 class="font-bold text-3xl">
        {{ newsLetter?.email }}
      </h2>
    </div>
  </UContainer>
</template>
