export function useIBConnectionStatus(connectionId: number) {
  const { $echo } = useNuxtApp()

  // State is keyed per connectionId to avoid cross-connection sharing
  const connectionStatus = useState<'disconnected' | 'connecting' | 'connected'>(`ib-connection-status-${connectionId}`, () => 'disconnected')
  const lastEventTime = useState<Date | null>(`ib-connection-last-event-${connectionId}`, () => null)
  const listenerUserId = useState<number | null>(`ib-connection-listener-user-id-${connectionId}`, () => null)
  const timeoutInterval = useState<ReturnType<typeof setInterval> | null>(`ib-connection-timeout-interval-${connectionId}`, () => null)

  const _startListening = (userId: number) => {
    if (listenerUserId.value === userId) return
    listenerUserId.value = userId

    if ($echo) {
      $echo.private(`ib-connection.${userId}.${connectionId}`)
        .listen('.connection-status', () => {
          lastEventTime.value = new Date()
          connectionStatus.value = 'connected'
        })
    }
  }

  const _startWatchdog = () => {
    if (timeoutInterval.value) return
    timeoutInterval.value = setInterval(() => {
      if (lastEventTime.value && connectionStatus.value === 'connected') {
        const diff = new Date().getTime() - lastEventTime.value.getTime()
        if (diff > 30000) {
          connectionStatus.value = 'disconnected'
        }
      }
    }, 5000)
  }

  const setup = async (userId: number) => {
    const { data, error } = await useGet(`/ib-users/${userId}/connections/${connectionId}/ib-connection`)
    const responseData = data as { data?: { status?: string } } | null

    if (!error && responseData?.data) {
      const dbStatus = responseData.data.status
      if (dbStatus === 'connecting' || dbStatus === 'connected') {
        connectionStatus.value = 'connecting'
        _startListening(userId)
      }
      else {
        connectionStatus.value = 'disconnected'
      }
    }
    else {
      connectionStatus.value = 'disconnected'
    }

    _startWatchdog()
  }

  const stoppingContainer = useState<boolean>(`ib-connection-stopping-${connectionId}`, () => false)

  const stopContainer = async () => {
    const toast = useToast()
    stoppingContainer.value = true
    try {
      const { error } = await usePost('/ib-gateway/trading-bots/stop', {})

      if (!error) {
        lastEventTime.value = null
        toast.add({ title: 'Disconnecting', description: 'The trading bot is shutting down. Status will update shortly.', color: 'success' })
      }
      else {
        toast.add({ title: 'Error', description: 'Failed to stop the container.', color: 'error' })
      }
    }
    catch (err) {
      console.error('Failed to stop container:', err)
      toast.add({ title: 'Error', description: 'Failed to stop the container.', color: 'error' })
    }
    finally {
      stoppingContainer.value = false
    }
  }

  const teardown = () => {
    if (timeoutInterval.value) {
      clearInterval(timeoutInterval.value)
      timeoutInterval.value = null
    }
    if (listenerUserId.value && $echo) {
      $echo.leave(`ib-connection.${listenerUserId.value}.${connectionId}`)
      listenerUserId.value = null
    }
  }

  return { connectionStatus, stoppingContainer, setup, stopContainer, teardown }
}
