export function useEntitySeoMeta(entityId: string | string[] | undefined, entityType: 'portfolio' | 'signal-account') {
  const id = Array.isArray(entityId) ? entityId[0] : (entityId ?? '')
  const { data: entity } = useResource(`/entities/${id}?entity_type=${entityType}`)

  const stripHtml = (html: string) => html.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()
  const extractDescription = (desc: unknown): string => {
    if (!desc) return ''
    if (typeof desc === 'object' && desc !== null && 'blocks' in desc) {
      return (desc as { blocks: Array<{ data?: { text?: string } }> }).blocks
        .map(b => stripHtml(b.data?.text ?? ''))
        .filter(t => t.trim())
        .join(' ')
        .trim()
    }
    return typeof desc === 'string' ? stripHtml(desc) : ''
  }

  const entityDescription = computed(() => {
    const text = extractDescription(entity.value?.description)
    return text ? text.slice(0, 200) : 'AI strategies that evolve to manage funds.'
  })

  useSeoMeta({
    title: () => entity.value?.name ? `${entity.value.name} | myStockDNA` : 'myStockDNA',
    description: entityDescription,
    ogTitle: () => entity.value?.name ?? 'myStockDNA',
    ogDescription: entityDescription,
  })

  return { entity }
}
