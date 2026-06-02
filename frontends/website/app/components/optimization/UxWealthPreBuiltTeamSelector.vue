<template>
  <div>
    <div class="flex items-center gap-4">
      <UPopover>
        <UButton
          icon="i-lucide-layers"
          trailing-icon="i-lucide-chevron-down"
          variant="outline"
          :color="selectedTeam ? 'info' : 'neutral'"
          :ui="{ base: 'transition-all duration-300', label: selectedTeam ? 'font-bold text-blue-500' : '' }"
          :label="selectedTeam ? selectedTeam?.name : 'Choose predefined portfolio'"
        />
        <template #content="{ close }">
          <UFieldGroup
            orientation="vertical"
            :ui="{ base: 'divide-y border' }"
          >
            <UButton
              v-for="team in teams"
              :key="team.code"
              :ui="{ base: 'p-4 w-full', label: 'whitespace-pre-line text-start' }"
              variant="ghost"
              :icon="team.icon"
              :label="team.name"
              @click.stop="onSelect(team, close)"
            />
          </UFieldGroup>
        </template>
      </UPopover>

      <UPopover v-if="versionOptions.length > 1">
        <UButton
          trailing-icon="i-lucide-chevron-down"
          variant="outline"
          color="info"
          :ui="{ base: 'font-bold' }"
          :label="selectedVersion?.label"
        />
        <template #content="{ close }">
          <UFieldGroup
            orientation="vertical"
            :ui="{ base: 'divide-y border' }"
          >
            <UButton
              v-for="version in versionOptions"
              :key="version.code"
              :ui="{ base: 'p-4 w-full', label: 'whitespace-pre-line' }"
              variant="ghost"
              :label="version.label"
              @click.stop="onSelectVersion(version, close)"
            />
          </UFieldGroup>
        </template>
      </UPopover>

      <UButton
        v-if="selectedTeam?.code === 'blind-folded-chimp'"
        icon="i-lucide-dices"
        variant="ghost"
        color="info"
        @click.stop="setPlayers"
      />
    </div>
    <p
      v-if="selectedTeam"
      class="mt-2"
    >
      <span v-if="selectedTeam?.code === 'worst-snp-500-stocks'">
        Worst S&P 500 stocks of the decade; taken from this
        <a
          href="https://www.benzinga.com/markets/commodities/19/12/15048054/10-worst-performing-s-p-500-stocks-of-the-decade"
          rel="noreferrer noopener"
          target="_blank"
          class="text-blue-500 underline"
        >link</a>
        to showcase Darwin's ability to manage risk even with "bad" players
      </span>
      <span v-else>{{ selectedTeam?.subtext }}</span>
    </p>
  </div>
</template>

<script setup lang="ts">
import { v4 as uuidv4 } from 'uuid'

const props = withDefaults(
  defineProps<{
    playerType: string
    exchange: string
    isQueryConstraintsLoaded?: boolean
  }>(),
  { isQueryConstraintsLoaded: false },
)

const emit = defineEmits(['players', 'constraints', 'optimize'])

const runtimeConfig = useRuntimeConfig()

const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL
const MTE_TOKEN = runtimeConfig.public.MTE_TOKEN

const route = useRoute()

const query = route.query

const selectedTeam = ref(null)
const versionOptions = ref([])
const selectedVersion = ref(null)

const fetchAllStrategies = async (playerType: string) => {
  let source = null

  if (playerType === 'uxwp_strategies') {
    source = 'ux-wealth-strategies'
  }
  if (playerType === 'strategy') {
    source = 'strategies'
  }

  const { data, error } = await useGet(`${MTE_BASE_URL}/${source}`, {
    headers: {
      Authorization: `Bearer ${MTE_TOKEN}`,
    },
    params: {
      per_page: 9999,
    },
  })

  if (error) return []

  return data?.data || []
}

const allMTEStrategies = ref([])
const allUxStrategies = ref([])

const uxwpStrategyTeams = [
  {
    name: 'Blind-folded Chimp',
    code: 'blind-folded-chimp',
    icon: 'i-emojione-monotone-monkey',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        ux_wealth_strategy: [],
        mte_strategy: [],
        constraints: {
          target_volatility: 15,
          max: 100,
        },
      },
    ],
  },
  {
    name: 'UX Blend Active - Conservative',
    code: 'ux-blend-active-conservative',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        ux_wealth_strategy: [
          {
            id: 23,
          },
          {
            id: 54,
            max: 0,
          },
          {
            id: 115,
            max: 0,
          },
          {
            id: 150,
            max: 0,
          },
          {
            id: 57,
            max: 0,
          },
          {
            id: 3,
          },
          {
            id: 116,
            max: 0,
          },
          {
            id: 34,
            max: 0,
          },
          {
            id: 5,
            max: 0,
          },
          {
            id: 17,
            max: 0,
          },
          {
            id: 70,
          },
          {
            id: 87,
            max: 0,
          },
          {
            id: 134,
            max: 0,
          },
        ],
        mte_strategy: [
          {
            id: 53,
          },
          {
            id: 32,
          },
          {
            id: 39,
          },
          {
            id: 30,
          },
        ],

        constraints: {
          target_volatility: 3,
          max: 100,
        },
      },
    ],
  },
  {
    name: 'UX Blend Active - Moderate',
    code: 'ux-blend-active-moderate',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        ux_wealth_strategy: [
          {
            id: 23,
          },
          {
            id: 54,
            max: 0,
          },
          {
            id: 115,
            max: 0,
          },
          {
            id: 150,
            max: 0,
          },
          {
            id: 57,
            max: 0,
          },
          {
            id: 3,
          },
          {
            id: 116,
            max: 0,
          },
          {
            id: 34,
            max: 0,
          },
          {
            id: 5,
            max: 0,
          },
          {
            id: 17,
            max: 0,
          },
          {
            id: 70,
          },
          {
            id: 87,
            max: 0,
          },
          {
            id: 134,
            max: 0,
          },
        ],
        mte_strategy: [
          {
            id: 53,
          },
          {
            id: 32,
          },
          {
            id: 39,
          },
          {
            id: 30,
          },
        ],

        constraints: {
          target_volatility: 5,
          max: 100,
        },
      },
    ],
  },
  {
    name: 'UX Blend Active - Growth',
    code: 'ux-blend-active-growth',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        ux_wealth_strategy: [
          {
            id: 23,
          },
          {
            id: 54,
            max: 0,
          },
          {
            id: 115,
            max: 0,
          },
          {
            id: 150,
            max: 0,
          },
          {
            id: 57,
            max: 0,
          },
          {
            id: 3,
          },
          {
            id: 116,
            max: 0,
          },
          {
            id: 34,
            max: 0,
          },
          {
            id: 5,
            max: 0,
          },
          {
            id: 17,
            max: 0,
          },
          {
            id: 70,
          },
          {
            id: 87,
            max: 0,
          },
          {
            id: 134,
            max: 0,
          },
        ],
        mte_strategy: [
          {
            id: 53,
          },
          {
            id: 32,
          },
          {
            id: 39,
          },
        ],
        constraints: {
          max: 100,
        },
      },
    ],
  },
  {
    name: 'UX Blend Active - Aggressive',
    code: 'ux-blend-active-aggressive',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        ux_wealth_strategy: [
          {
            id: 23,
          },
          {
            id: 54,
            max: 0,
          },
          {
            id: 115,
            max: 0,
          },
          {
            id: 150,
            max: 0,
          },
          {
            id: 57,
            max: 0,
          },
          {
            id: 3,
          },
          {
            id: 116,
            max: 0,
          },
          {
            id: 34,
            max: 0,
          },
          {
            id: 5,
            max: 0,
          },
          {
            id: 17,
            max: 0,
          },
          {
            id: 70,
          },
          {
            id: 87,
            max: 0,
          },
          {
            id: 134,
            max: 0,
          },
        ],
        mte_strategy: [
          {
            id: 53,
          },
          {
            id: 32,
            max: 0,
          },
          {
            id: 39,
            max: 0,
          },
        ],

        constraints: {
          max_number_of_players: 5,
          trend_risk_control: 'no',
          target_volatility: 20,
          max: 100,
        },
      },
    ],
  },
]

const teams = computed(() => {
  {
    const teams = {
      uxwp_strategies: uxwpStrategyTeams,
    }

    return teams[props.playerType]
  }
})

const pickRandomPlayers = (
  numberOfPlayers: number,
  players: Record<string, string | number | undefined>[],
  playerType: string,
) => {
  const randomPlayers: Record<string, string | number | undefined>[] = []
  const allPlayers = [...players]

  while (randomPlayers.length < numberOfPlayers) {
    const randomIndex = Math.floor(Math.random() * allPlayers.length)
    const randomPlayer = allPlayers[randomIndex]
    randomPlayers.push({
      id: randomPlayer?.id,
      name: randomPlayer?.name,
      label: randomPlayer?.name,
      type: playerType,
    })
    allPlayers.splice(randomIndex, 1)
  }
  return randomPlayers
}

const setBlindChimpPlayers = (numberOfPlayers: number) => {
  const numberOfMTEStrategies = Math.floor(
    Math.random() * (numberOfPlayers + 1),
  )
  // const numberOfUxStrategies = numberOfPlayers - numberOfMTEStrategies
  const numberOfUxStrategies = numberOfPlayers

  const index = teams.value.findIndex(
    team => team.code === 'blind-folded-chimp',
  )
  const blindChimp = teams.value[index]?.versions[selectedVersion.value?.code]

  blindChimp.ux_wealth_strategy = pickRandomPlayers(
    numberOfUxStrategies,
    allUxStrategies.value,
    'ux_wealth_strategy',
  )
  // blindChimp.mte_strategy = pickRandomPlayers(
  //   numberOfMTEStrategies,
  //   allMTEStrategies.value,
  //   'mte_strategy',
  // )
}

const setPlayers = () => {
  const team = selectedTeam.value?.versions[selectedVersion.value?.code]

  let players = []

  if (props.playerType === 'uxwp_strategies') {
    if (selectedTeam.value?.code === 'blind-folded-chimp') {
      setBlindChimpPlayers(10)
    }

    const playerMax
      = team?.constraints?.max || team?.constraints?.max == 0
        ? team?.constraints?.max
        : 30

    const playerTemplate = player => ({
      uuid: uuidv4(),
      id: player.id,
      name: player?.name,
      label: player?.name,
      type: player?.type,
      min: player?.min || 0,
      max: player?.max || player?.max == 0 ? player?.max : playerMax,
    })

    players = players.concat(team?.ux_wealth_strategy.map(playerTemplate))
    players = players.concat(team?.mte_strategy.map(playerTemplate))
  }

  emit('players', players)

  if (team?.constraints) {
    emit('constraints', team.constraints)
  }
}

const onSelect = (team, close) => {
  close()

  selectedTeam.value = team

  versionOptions.value = team.versions
  selectedVersion.value = team.versions[0]
  setPlayers()
}

const preloadPlayersFromQueryString = (allMTEStrategies, allUxStrategies) => {
  if (query?.players) {
    const queryPlayers = query?.players.toString().split('|')
    const players = []

    if (query?.player_type === 'uxwp_strategies') {
      queryPlayers.forEach((player) => {
        const id = parseInt(player.split(',')[0])
        const type = player.split(',')[3]
        let strategy = {}

        if (type === 'ux_wealth_strategy') {
          strategy = allUxStrategies.find(p => p.id === id)
        }
        if (type === 'mte_strategy') {
          strategy = allMTEStrategies.find(p => p.id === id)
        }

        players.push({
          uuid: uuidv4(),
          id,
          name: strategy.name,
          label: strategy.name,
          type,
          min: player.split(',')[1] || 0,
          max: player.split(',')[2] || 30,
        })
      })
      emit('players', players)
    }

    emit('optimize')
  }
}

onMounted(async () => {
  allMTEStrategies.value = await fetchAllStrategies('strategy')
  allUxStrategies.value = await fetchAllStrategies('uxwp_strategies')

  uxwpStrategyTeams.map(team =>
    team.versions.map((version) => {
      version.ux_wealth_strategy = version.ux_wealth_strategy.map((player) => {
        const strategy = allUxStrategies.value.find(p => p.id === player.id)
        return {
          name: strategy?.name,
          label: strategy?.name,
          type: 'ux_wealth_strategy',
          ...player,
        }
      })

      version.mte_strategy = version.mte_strategy.map((player) => {
        const strategy = allMTEStrategies.value.find(p => p.id === player.id)
        return {
          name: strategy?.name,
          label: strategy?.name,
          type: 'mte_strategy',
          ...player,
        }
      })

      return version
    }),
  )

  if (!props.isQueryConstraintsLoaded) {
    preloadPlayersFromQueryString(allMTEStrategies.value, allUxStrategies.value)
  }
})
</script>
