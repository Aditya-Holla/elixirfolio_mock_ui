<template>
  <Scatter v-bind="$attrs" />
</template>

<script setup lang="ts">
import { Scatter } from 'vue-chartjs'
import zoomPlugin from 'chartjs-plugin-zoom'

import {
  Chart as ChartJS,
  Title,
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
  Legend,
  LineElement,
  LinearScale,
  PointElement,
  CategoryScale,
  LogarithmicScale,
  zoomPlugin,
)
</script>
