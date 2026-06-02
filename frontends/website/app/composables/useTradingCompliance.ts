export function useTradingCompliance() {
  const isOpen = ref(false)
  let pendingAction: (() => void) | null = null

  const requireAcknowledgement = (action: () => void) => {
    pendingAction = action
    isOpen.value = true
  }

  const acknowledge = () => {
    isOpen.value = false
    pendingAction?.()
    pendingAction = null
  }

  return { isOpen, requireAcknowledgement, acknowledge }
}
