export default function (defaultConfiguration: object = {}, isLoadShareLinkConfiguration: boolean = false) {
  const route = useRoute()
  const router = useRouter()
  const toast = useToast()

  const query = route.query

  const { corePlayerTypeOptions } = useDarwin4ParameterOptions()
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

  const isAllocationAccessible = computed(() => {
    if (isPortfolioSelected.value && portfolioFingerPrint.value === customPortfolioFingerPrint.value) {
      return isPortfolioAllocationAccessible.value
    }
    return isCustomAllocationAccessible.value
  })

  const getQueryIndicators = () => {
    if (query?.indicators) {
      const indicators = query?.indicators?.split('|')

      return indicators.map((indicator: string) => ({
        id: indicator.split(',')[0],
        type: indicator.split(',')[1],
      }))
    }
    return []
  }

  const indicators = ref(getQueryIndicators())

  const state = ref({
    configuration: useDarwin4Configuration(defaultConfiguration, isLoadShareLinkConfiguration),
    players: [],
    assets: [],
    exchange: query?.exchange || 'usa',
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

    const _assets = Array(..._state?.assets || [])
      .map(asset => String(`${asset?.id}_${asset?.type}`).toLowerCase())
      .sort()
      .toString()

    return `${_configuration}|${_players}|${_assets}`
  }

  const resetResult = () => {
    isShowResult.value = false
    portfolioDescription.value = null
    optimizationResult.value = null
  }

  const getPlayerExistInAssets = () =>
    state.value.assets.filter(asset =>
      state.value.players.some(({ id }) =>
        asset.id ? asset.id === id : false,
      ),
    )

  const resetConfiguration = (playerType: string) => {
    state.value.configuration.asset_diversification_control = 'none'
    state.value.configuration.start_date = '2005-01-01'

    if (playerType == 'ticker') {
      state.value.configuration.asset_diversification_control = 'L1'
    }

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

  const onChangeAllocationAccessibility = (_isAllocationAccessible: boolean) => {
    isPortfolioAllocationAccessible.value = _isAllocationAccessible
  }

  const onPortfolioChanged = (portfolio: DarwinPortfolio) => {
    resetResult()

    if (portfolio == null) {
      isPortfolioSelected.value = false
      return
    }

    state.value.configuration = useDarwin4Configuration(portfolio.configuration)

    const _players = []
    const _assets = []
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
        _assets.push(_player)
        return
      }
      _players.push(_player)
    })

    state.value.players = _players
    state.value.assets = _assets

    isPortfolioSelected.value = true
    portfolioFingerPrint.value = createStateFingerPrint(state.value)
  }

  const onPortfolioLoading = (_isPortfolioLoading: boolean) => {
    isPortfolioLoading.value = _isPortfolioLoading
  }

  const getWarnings = (warnings) => {
    const existInAssets = getPlayerExistInAssets()
    if (warnings?.duplicate_players) {
      warnings.duplicate_players = warnings?.duplicate_players?.filter(
        player => !existInAssets.some(p => p.id == player),
      )

      if (warnings.duplicate_players?.length == 0) {
        warnings.duplicate_players = null
      }
    }

    if (existInAssets.length != 0) {
      return {
        exist_in_assets: existInAssets.map(player => player.id),
        ...warnings,
      }
    }
    return warnings
  }

  const onOptimize = async () => {
    errors.value = []
    customPortfolioFingerPrint.value = createStateFingerPrint(state.value)
    isProcessing.value = true
    resetResult()

    const filterPlayers = (players: Player[]): Player[] => {
      return players.filter(player => player.id != null)
        .map(player => ({
          id: player.id,
          name: player.name,
          type: player.type,
          min: player.min,
          max: player.max,
        }))
    }

    await useCsrfCookie()

    const { data, error } = await usePost(`/optimize`, {
      ...unref(state),
      players: filterPlayers(state.value.players),
      assets: filterPlayers(state.value.assets),
    }, {
      key: `darwin-4-${Date.now()}`,
    })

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
      const { data, error } = await useGet(`/optimize`, {
        params: {
          optimization_id: optimizationID,
        },
        options: {
          key: `darwin-4-${Date.now()}`,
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

      state.value.configuration = useDarwin4Configuration(data?.darwin_state?.configuration)
      state.value.players = data?.darwin_state?.players
      state.value.assets = data?.darwin_state?.assets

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

  provide('configuration', state)
  provide('errors', errors)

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

  return {
    state,
    optimizationResult,
    warnings,
    indicators,
    isProcessing,
    isShowResult,
    resetResult,
    onOptimize,
    portfolioHandler,
    onLoadDarwinResult,
  }
}
