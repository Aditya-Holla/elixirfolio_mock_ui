<script setup lang="ts">
withDefaults(defineProps<{
  shareLink?: string | null
  createdOn: string
}>(), {
  shareLink: null,
})

const strategyName = defineModel('strategyName', { type: String })
const preparedFor = defineModel('preparedFor', { type: String })
const preparedBy = defineModel('preparedBy', { type: String })
const advisorNote = defineModel('advisorNote', { type: String, default: null })
</script>

<template>
  <div>
    <table class="info-table w-full">
      <tbody>
        <tr>
          <td class="info-label">
            Strategy Name:
          </td>
          <td class="info-value">
            <InputField
              v-model="strategyName"
              class="print:hidden"
            />
            <strong class="hidden print:inline">{{ strategyName }}</strong>
          </td>
        </tr>
        <tr>
          <td class="info-label">
            Prepared For:
          </td>
          <td class="info-value">
            <InputField
              v-model="preparedFor"
              class="print:hidden"
            />
            <span class="hidden print:inline">{{ preparedFor }}</span>
          </td>
        </tr>
        <!-- <tr>
          <td class="info-label">
            Prepared By:
          </td>
          <td class="info-value">
            <InputField
              v-model="preparedBy"
              class="print:hidden"
            />
            <span class="hidden print:inline">{{ preparedBy }}</span>
          </td>
        </tr> -->
        <tr>
          <td class="info-label">
            Created On:
          </td>
          <td class="info-value">
            {{ createdOn }}
          </td>
        </tr>
        <tr v-if="shareLink">
          <td class="info-label">
            Model Configuration:
          </td>
          <td class="info-value">
            <div class="flex flex-col">
              <a
                :href="shareLink"
                target="_blank"
                class="text-blue-500 transition-all duration-300 hover:text-blue-700"
              >
                Link
              </a>
              <span class="text-xs">This page documents the configuration and historical performance used to generate the analysis shown in this report. It is provided for transparency and reference purposes only and does not constitute a recommendation or an invitation to implement the model.</span>
            </div>
          </td>
        </tr>
        <!-- Additional rows slot for custom fields -->
        <slot name="additional_rows" />
        <tr class="hidden">
          <td class="info-label align-top">
            Note:
          </td>
          <td class="info-value">
            <UTextarea
              v-model="advisorNote"
              class="w-full print:hidden"
              :rows="3"
            />
            <span class="hidden print:block whitespace-pre-wrap">{{ advisorNote }}</span>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
/* Styles moved to @/assets/styles/report.css - using .info-table class */
</style>
