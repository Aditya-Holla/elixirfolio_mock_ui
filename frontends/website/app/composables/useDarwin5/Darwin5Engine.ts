export default function (defaultConfiguration: object = {}, isLoadShareLinkConfiguration: boolean = false) {
  const route = useRoute()
  const router = useRouter()
  const toast = useToast()

  const { corePlayerTypeOptions } = useDarwin5ParameterOptions()
  const { user } = useAuthStore()

  const currentCorePlayerType = ref(corePlayerTypeOptions[0].value)
  const optimizationResult = ref(null)
  const portfolioDescription: Ref<string | null | undefined> = ref(null)
  const warnings = ref(null)
  const isShowResult = ref(false)
  const isProcessing = ref(false)
  const isPortfolioLoading = ref(false)

  const isCustomAllocationAccessible = ref(Boolean(user?.settings?.view_custom_allocations))
  const isPortfolioAllocationAccessible = ref(false)
  const isPortfolioSelected = ref(false)
  const portfolioFingerPrint = ref('')
  const customPortfolioFingerPrint = ref('')
  const errors = ref([])

  const state = ref({
    configuration: useDarwin5Configuration(defaultConfiguration, isLoadShareLinkConfiguration),
    players: [],
  })

  const isAllocationAccessible = computed(() => {
    if (isPortfolioSelected.value && portfolioFingerPrint.value === customPortfolioFingerPrint.value) {
      return isPortfolioAllocationAccessible.value
    }
    return isCustomAllocationAccessible.value
  })

  const resetAllocationAccessible = () => {
    isPortfolioAllocationAccessible.value = false
  }

  const createStateFingerPrint = (_state: object): string => {
    const _configuration = Object.entries(_state?.configuration)
      .map(([key, value]) => `${key}:${value}`)
      .sort()
      .toString()

    const _players = Array(..._state?.players || [])
      .map(player => String(`${player?.id}_${player?.type}`).toLowerCase())
      .sort()
      .toString()

    return `${_configuration}|${_players}`
  }

  const onChangeAllocationAccessibility = (_isAllocationAccessible: boolean) => {
    isPortfolioAllocationAccessible.value = _isAllocationAccessible
  }

  const resetResult = () => {
    isShowResult.value = false
    portfolioDescription.value = null
    optimizationResult.value = null
    errors.value = []
  }

  const resetConfiguration = (playerType: string) => {
    state.value.configuration.start_date = '2005-01-01'

    if (playerType == 'ux-wealth-strategy') {
      state.value.configuration.start_date = '2007-01-01'
    }
  }

  const onReset = (playerType: string = 'ticker') => {
    resetResult()
    resetConfiguration(playerType)
    resetAllocationAccessible()
  }

  const onChangeCorePlayerType = (playerType: string) => {
    onReset(playerType)
  }

  const onPortfolioChanged = (portfolio: DarwinPortfolio) => {
    resetResult()

    if (portfolio == null) {
      isPortfolioSelected.value = false
      return
    }

    state.value.configuration = useDarwin5Configuration(portfolio.configuration)

    const _players: Player[] = []
    portfolioDescription.value = portfolio?.group?.description

    portfolio.players.forEach((player) => {
      const _player = Object({
        ...player,
        id: player.type !== 'ticker' ? player.player_id : player.symbol,
        uuid: player.id,
        label: player.name,
        type: player.type,
      })

      if (player.is_diversified_asset) {
        return
      }
      _players.push(_player)
    })

    state.value.players = _players

    isPortfolioSelected.value = true
    portfolioFingerPrint.value = createStateFingerPrint(state.value)
  }

  const onPortfolioLoading = (_isPortfolioLoading: boolean) => {
    isPortfolioLoading.value = _isPortfolioLoading
  }

  const getWarnings = (warnings) => {
    return warnings
  }

  const onOptimize = async () => {
    errors.value = []
    customPortfolioFingerPrint.value = createStateFingerPrint(state.value)
    isProcessing.value = true
    resetResult()

    await useCsrfCookie()

    const { data, error } = await usePost(`/optimize/darwin-v5`, {
      ...unref(state),
      players: state.value.players
        .filter((player: Player) => player.id != null && !player.isExcluded)
        .map((player: Player) => ({
          id: player.id,
          name: player.name,
          type: player.type,
          min: player.min,
          max: player.max,
        })),
    },
    {
      key: `darwin-5-${Date.now()}`,
    },
    )

    if (error) {
      errors.value = error.data?.errors || []
      toast.add({ title: 'Failed to optimize', description: error.data?.message, color: 'error' })
      isProcessing.value = false
      return
    }

    optimizationResult.value = data?.data
    warnings.value = getWarnings(optimizationResult.value?.warnings)

    isProcessing.value = false
    isShowResult.value = true

    await router.push({ hash: '#results', query: route.query })
  }

  const onLoadDarwinResult = async (optimizationID: string) => {
    isProcessing.value = true

    try {
      const { data, error } = await useGet(`/optimize/darwin-v5`, {
        params: {
          optimization_id: optimizationID,
        },
        options: {
          key: `darwin-5-${Date.now()}`,
        },
      })

      if (error) {
        toast.add({ title: 'Failed to load darwin result.', color: 'error' })
        onReset()
        return
      }

      if (!data) {
        throw new Error('Failed to load darwin result.')
      }

      state.value.configuration = useDarwin5Configuration(data?.darwin_state?.configuration)
      state.value.players = data?.darwin_state?.players

      customPortfolioFingerPrint.value = createStateFingerPrint(state.value)

      optimizationResult.value = {
        ...data,
        optimization_id: optimizationID,

      }
      warnings.value = getWarnings(data?.warnings)

      isShowResult.value = true

      await router.push({ hash: '#results', query: route.query })
    }
    catch {
      toast.add({ title: 'Failed to load darwin result.', color: 'error' })
      onReset()
    }
    finally {
      isProcessing.value = false
    }
  }

  const portfolioHandler = () => ({
    isPortfolioLoading,
    isAllocationAccessible,
    portfolioDescription,
    currentCorePlayerType,
    onChangeCorePlayerType,
    onPortfolioChanged,
    onPortfolioLoading,
    onChangeAllocationAccessibility,
  })

  provide('configuration', state)
  provide('errors', errors)

  return {
    state,
    optimizationResult,
    warnings,
    isProcessing,
    isShowResult,
    resetResult,
    onOptimize,
    portfolioHandler,
    onLoadDarwinResult,
  }
}
