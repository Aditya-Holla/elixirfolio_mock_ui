<script setup lang="ts">
withDefaults(defineProps<{
  label: string
  toolTipMessage?: string
}>(), {})
</script>

<template>
  <div class="flex items-center justify-between text-sm">
    <div class="flex items-center">
      <slot name="label">
        <label class="text-slate-700"> {{ label }} </label>
      </slot>
      <UTooltip
        v-if="toolTipMessage|| $slots?.toolTipMessage"
        :delay-duration="300"
        :text="toolTipMessage"
        :ui="{ content: 'h-auto p-4 rounded-sm border-t-4 border-orange-500 w-fit max-w-120' }"
      >
        <UIcon
          name="i-lucide-info"
          class="ml-2 size-4 cursor-pointer text-slate-400 transition-all duration-300 hover:text-blue-500 print:hidden"
        />

        <template
          v-if="$slots?.toolTipMessage"
          #content
        >
          <div class="space-y-4 leading-normal text-slate-600">
            <slot name="toolTipMessage" />
          </div>
        </template>
      </UTooltip>
    </div>
    <slot />
  </div>
</template>
