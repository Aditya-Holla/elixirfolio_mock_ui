<template>
  <Line v-bind="$attrs" />
</template>

<script setup lang="ts">
import { Line } from 'vue-chartjs'
import {
  Chart as ChartJS,
  Title,
  Filler,
  Tooltip,
  Legend,
  LineElement,
  LinearScale,
  PointElement,
  CategoryScale,
  LogarithmicScale,
} from 'chart.js'

ChartJS.register(
  Title,
  Tooltip,
  Filler,
  Legend,
  LineElement,
  LinearScale,
  PointElement,
  CategoryScale,
  LogarithmicScale,
)
</script>
