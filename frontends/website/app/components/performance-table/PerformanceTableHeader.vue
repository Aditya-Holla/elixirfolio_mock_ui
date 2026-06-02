<template>
  <thead>
    <tr>
      <td
        v-for="weekday in weekdays"
        :key="weekday"
        class="bg-gray-100 p-2 text-center font-bold"
      >
        {{ weekday }}
      </td>
    </tr>
  </thead>
</template>

<script setup lang="ts">
const weekdays = ref([
  'Year',
  'Jan',
  'Feb',
  'Mar',
  'Apr',
  'May',
  'Jun',
  'Jul',
  'Aug',
  'Sep',
  'Oct',
  'Nov',
  'Dec',
  'Annual',
])
</script>
