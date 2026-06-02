export default function useTabs(tabs) {
  const _tabs = ref(tabs)
  const currentTab = ref('0')
  let sourceTab = null

  const add = (tab) => {
    sourceTab = currentTab.value
    const index = _tabs.value.findIndex(t => t.id === tab.id)

    if (index > 0) {
      currentTab.value = `${index}`

      return
    }

    _tabs.value.push(tab)

    currentTab.value = `${_tabs.value.length - 1}`
  }

  const remove = async (tab) => {
    if (tab.isPermanent)
      return

    await nextTick(() => {
      const index = _tabs.value.indexOf(tab)

      const closingCurrentTab = parseInt(currentTab.value) === index

      _tabs.value.splice(index, 1)

      if (closingCurrentTab) {
        currentTab.value = sourceTab ?? '0'
      }
    })
  }

  const playerTabs = computed(() => _tabs.value.filter(tab => !tab.isPermanent))

  return {
    currentTab,
    tabs: _tabs,
    add,
    remove,
    playerTabs,
  }
}
