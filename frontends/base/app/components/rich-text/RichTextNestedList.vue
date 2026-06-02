<script setup lang="ts">
const props = defineProps<{
  data: object
  prefix?: string
}>()

const list = computed(() =>
  props.data?.style === 'unordered'
    ? { tag: 'ul', type: null }
    : { tag: 'ol', type: 1 },
)
</script>

<template>
  <div
    v-if="data.items.length > 0"
    :class="list.tag == 'ol' ? 'ordered-list' : 'unordered-list'"
  >
    <component :is="list.tag">
      <li
        v-for="(item, index) in data.items"
        :key="index"
        :class="{ flex: list.tag === 'ol' }"
      >
        <div>
          <span
            class="rich-text-list-item"
            v-html="item.content"
          />
          <RichTextNestedList
            :data="{ style: data.style, ...item }"
            :prefix="prefix ? `${prefix}.${index + 1}` : `${index + 1}`"
          />
        </div>
      </li>
    </component>
  </div>
</template>

<style lang="css" scoped>
.unordered-list ul {
  list-style: disc;
  margin-left: 20px;
  padding-left: 0;
}

.ordered-list ol {
  counter-reset: item;
  list-style: none;
}
.ordered-list li:before {
  counter-increment: item;
  content: counter(item) '. ';
  margin-right: 5px;
}

.ordered-list ol ol li:before {
  content: counters(item, '.') ' ';
}
</style>
