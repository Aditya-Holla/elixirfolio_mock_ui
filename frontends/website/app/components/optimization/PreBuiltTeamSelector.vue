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
      <span v-if="selectedTeam.code === 'worst-snp-500-stocks'">
        Worst S&P 500 stocks of the decade; taken from this
        <a
          href="https://www.benzinga.com/markets/commodities/19/12/15048054/10-worst-performing-s-p-500-stocks-of-the-decade"
          rel="noreferrer noopener"
          target="_blank"
          class="text-blue-500 underline"
        >link</a>
        to showcase Darwin's ability to manage risk even with "bad" players
      </span>
      <span v-else>{{ selectedTeam.subtext }}</span>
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

const tickers = {
  nasdaq: [
    'AAPL',
    'ADBE',
    'ADI',
    'ADP',
    'ADSK',
    'ALGN',
    'AMAT',
    'AMD',
    'AMGN',
    'AMZN',
    'ANSS',
    'ASML',
    'ATVI',
    'AVGO',
    'BIDU',
    'BIIB',
    'BKNG',
    'BMRN',
    'CDNS',
    'CDW',
    'CHKP',
    'CHTR',
    'CMCSA',
    'COST',
    'CPRT',
    'CRM',
    'CSCO',
    'CSX',
    'CTAS',
    'CTSH',
    'DLTR',
    'DOCU',
    'DXCM',
    'EA',
    'EBAY',
    'EXC',
    'FAST',
    'META',
    'FISV',
    'FOX',
    'FOXA',
    'GILD',
    'GOOG',
    'GOOGL',
    'IDXX',
    'ILMN',
    'INCY',
    'INTC',
    'INTU',
    'ISRG',
    'JD',
    'KDP',
    'KHC',
    'KLAC',
    'LBTYA',
    'LBTYK',
    'LRCX',
    'LULU',
    'MAR',
    'MCHP',
    'MDLZ',
    'MELI',
    'MNST',
    'MSFT',
    'MU',
    'NFLX',
    'NTES',
    'NVDA',
    'NXPI',
    'ORLY',
    'PAYX',
    'PCAR',
    'PDD',
    'PEP',
    'PYPL',
    'QCOM',
    'REGN',
    'ROST',
    'SBUX',
    'SGEN',
    'SIRI',
    'SNPS',
    'SPLK',
    'SWKS',
    'TCOM',
    'TEAM',
    'TSLA',
    'TXN',
    'VRSK',
    'VRSN',
    'VRTX',
    'WBA',
    'WDAY',
    'XEL',
    'ZM',
  ],
  snp: [
    'AAPL',
    'ABBV',
    'ABT',
    'ACN',
    'ADBE',
    'AIG',
    'AMGN',
    'AMT',
    'AMZN',
    'AVGO',
    'BA',
    'BAC',
    'BDX',
    'BIIB',
    'BK',
    'BLK',
    'C',
    'CAT',
    'CHTR',
    'CL',
    'CMCSA',
    'COF',
    'COP',
    'COST',
    'CRM',
    'CSCO',
    'CVS',
    'CVX',
    'DHR',
    'DIS',
    'DOW',
    'DUK',
    'EL',
    'META',
    'FDX',
    'GD',
    'GE',
    'GILD',
    'GM',
    'GOOG',
    'GOOGL',
    'GS',
    'HD',
    'HON',
    'IBM',
    'INTC',
    'JNJ',
    'JPM',
    'KHC',
    'KMI',
    'KO',
    'LLY',
    'LMT',
    'LOW',
    'MA',
    'MCD',
    'MDLZ',
    'MDT',
    'MET',
    'MMM',
    'MO',
    'MRK',
    'MS',
    'MSFT',
    'NEE',
    'NFLX',
    'NKE',
    'NVDA',
    'ORCL',
    'PEP',
    'PFE',
    'PG',
    'PM',
    'PYPL',
    'QCOM',
    'RTX',
    'SBUX',
    'SLB',
    'SO',
    'SPG',
    'T',
    'TGT',
    'TXN',
    'UNH',
    'UNP',
    'UPS',
    'USB',
    'V',
    'VZ',
    'WBA',
    'WFC',
    'WMT',
    'XOM',
  ],
  c2: [
    13202557, 22906062, 30415311, 36590219, 42935936, 45259354, 46106678,
    47207945, 48167967, 48291280, 52737021, 55133113, 61362833, 62209324,
    62886572, 64385284, 64928903, 65806998, 66384676, 68456563, 69397847,
    70655686, 70915084, 71784468, 75421760, 75800796, 75976336, 76994439,
    77119743, 77330504, 77331265, 77453655, 77477692, 77708555, 77908334,
    78090812, 78115907, 132853401, 78864665, 80519926, 81128026, 81395015,
    81877382, 83242512, 83310944, 83803243, 83833839, 83853157, 84372841,
    84549575, 102125034, 49732080, 85139579, 85617966, 85633603, 86013807,
    87581363, 88565983, 89729849, 90483537, 90576475, 91328127, 115241041,
    49732123, 90020687, 90619263, 91748845, 92190352, 92635478, 93192881,
    93966504, 94025749, 94711468, 94987184, 95705352, 95709284, 96195601,
    96506348, 96866107, 97726126, 97864408, 98128454, 98599432, 98615567,
    98653073, 98852649, 49731991, 96584398, 98995198, 98996226, 98996797,
    100166454, 100314882, 100410338, 100590387, 100707640, 100722273, 101184692,
    101350309, 101359777, 101431285, 101545065, 101912301, 102081384, 102110837,
    102427198, 102427283, 102772812, 104155140, 104639073, 104822291, 104874116,
    104952602, 104957265, 105012926, 105498679, 105498828, 105912302, 105929505,
    106004078, 106187009, 106518251, 106600099, 106757041, 106804598, 106901765,
    107529017, 107858429, 115195169, 115316008, 115373531, 116738241, 141511950,
    97088697, 109284208, 109847989, 110145229, 110751645, 111262314, 111648302,
    112009090, 112069171, 112161121, 112385703, 112529050, 112627820, 112741637,
    112799907, 112840355, 112924886, 113103417, 114146885, 114948669, 115023400,
    115126366, 115197750, 115209318, 115351577, 115424989, 115897554, 116308970,
    116569211, 116569489, 116569503, 116636502, 117186532, 117216629, 117341012,
    117390638, 117442067, 117622973, 117690098, 117734561, 118177241, 118467314,
    118516275, 118633841, 119853794, 119935430, 120610209, 120622361, 120684937,
    120684979, 120734372, 121142031, 121405462, 121637126, 75517808, 118021477,
    121886558, 122298284, 123231599, 123479706, 123744523, 123909762, 123937705,
    123962173, 124125457, 124190857, 124291951, 124696549, 124703458, 124703587,
    124994120, 125082757, 125206069, 125237603, 125484323, 126054331, 126444124,
    126454200, 129749189,
  ],
}

const tickerTeams = [
  {
    name: 'Blind-folded Chimp',
    code: 'blind-folded-chimp',
    icon: 'i-emojione-monotone-monkey',
    subtext:
      'Each time you click on this, we simulate a blind-folded chimp throwing darts by randomly picking 10 stocks from the Nasdaq 100 and S&P 100.',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [],
        constraints: {
          max: 20,
          lifetime_risk_control: 'yes',
        },
      },
    ],
  },
  {
    name: 'Worst S&P 500 stocks',
    code: 'worst-snp-500-stocks',
    icon: 'i-lucide-list',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'ALGN',
          'GNRC',
          'M',
          'CHTR',
          'CTLT',
          'KHC',
          'SLB',
          'FCX',
          'MOS',
          'IBM',
        ],
        constraints: {
          max: 20,
          lifetime_risk_control: 'yes',
        },
      },
    ],
  },
  {
    name: '1X ETF\'s and Curated Stocks',
    code: '1x-etf-and-curated-stocks',
    icon: 'i-lucide-list',
    subtext:
      'Well diversified portfolio created by our research team consisting of better performing stocks from different sectors including technology, finance, discount stores, consumer staples, retail etc. Configured to optimize risk; tends not to be correlated to the market during high-risk periods.',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'NVDA',
          'MA',
          'AVGO',
          'LLY',
          'NFLX',
          'MSFT',
          'TJX',
          'UNH',
          'ILMN',
          'ORLY',
          'MCD',
          'V',
          'NOC',
          'DG',
          'AAPL',
          'AMD',
        ],
        constraints: {
          max: 20,
          lifetime_risk_control: 'yes',
        },
      },
    ],
  },
  {
    name: 'Defensive ETF\'s and Stocks',
    code: 'defensive-etf-and-stocks',
    icon: 'i-lucide-list',
    subtext:
      'Diversified portfolio consisting of stocks and ETF\'s with low correlation with the S&P 500',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'XAR',
          'TJX',
          'DG',
          'DLTR',
          'UNH',
          'LLY',
          'MCD',
          'TLT',
          'IEF',
          'GLD',
          'ORLY',
          'USDU',
          'PFIX',
          'BTAL',
        ],
        constraints: {
          asset_diversification_control: 'none',
          max: 30,
          players_max: {
            TJX: 15,
            DG: 15,
            DLTR: 15,
            UNH: 15,
            MCD: 15,
            LLY: 15,
            ORLY: 15,
          },
        },
      },
    ],
  },
  {
    name: 'Aggressive 3X ETF\'s and Stocks',
    code: 'aggressive-3x-etf-and-stocks',
    icon: 'i-lucide-list',
    subtext:
      'Well diversified portfolio created by our research team consisting of better performing stocks from different sectors including technology, finance, discount stores, consumer staples, retail etc. To get better alpha, also includes selected 3x ETF\'s. Configured for higher returns; tends to be correlated with the market.',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'NVDA',
          'MA',
          'AVGO',
          'LLY',
          'NFLX',
          'MSFT',
          'TJX',
          'UNH',
          'ILMN',
          'ORLY',
          'MCD',
          'V',
          'NOC',
          'DG',
          'AAPL',
          'AMD',
          'TQQQ',
          'SPXL',
          'SH',
          'TBT',
        ],
        constraints: {
          target_volatility: 100,
          max: 20,
          lookback_period: 5,
          players_max: { TQQQ: 30, SPXL: 30, SH: 30, TBT: 30 },
        },
      },
    ],
  },
  {
    name: 'ESG / Sharia Stocks',
    code: 'esg-sharia-stocks',
    icon: 'i-lucide-list',
    subtext:
      'Diversified portfolio consisting of companies that are ESG/ Sharia compliant. Excludes bonds and other interest earning instruments. Tends to be correlated to the market.',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'ADBE',
          'AMD',
          'ROST',
          'MSFT',
          'TMO',
          'SYK',
          'TSLA',
          'COP',
          'NXPI',
          'TJX',
          'NVDA',
          'GLD',
          'USDU',
        ],
        constraints: {
          asset_diversification_control: 'none',
          max: 20,
          lifetime_risk_control: 'yes',
          players_max: { USDU: 30, GLD: 30 },
        },
      },
    ],
  },
  {
    name: 'Bear Market ETF\'s',
    code: 'bear-market-etf',
    icon: 'i-lucide-list',
    subtext:
      'Consists of ETF\'s that are negatively correlated to the market. Should be used primarily as \'insurance\' in case of market drops.',
    versions: [
      {
        label: 'v2 - w/o inverse ETF\'s',
        code: 0,
        tickers: ['TLT', 'GLD', 'USDU', 'XLE', 'PFIX', 'XAR', 'IEF'],
        constraints: {
          asset_diversification_control: 'none',
          lookback_period: 5,
          max: 30,
        },
      },
      {
        label: 'v1 - with inverse ETF\'s',
        code: 1,
        tickers: [
          'TBT',
          'TLT',
          'IEF',
          'GLD',
          'SH',
          'UNG',
          'USDU',
          'XLE',
          'SVOL',
        ],
        constraints: {
          asset_diversification_control: 'none',
          max_number_of_players: 3,
          max: 30,
        },
      },
    ],
  },
  {
    name: 'FAANG and Friends',
    code: 'faang-and-friends',
    icon: 'i-lucide-list',
    subtext:
      'Consists of the top 10 NASDAQ constituents by weight plus a few non-correlated ETF\'s; optimized by Darwin. No leveraged or inverse ETF\'s.',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'META',
          'AMZN',
          'AAPL',
          'GOOG',
          'MSFT',
          'NFLX',
          'NVDA',
          'TSLA',
          'AVGO',
          'ADBE',
          'COST',
          'TLT',
          'GLD',
          'USDU',
          'PFIX',
          'XLE',
          'BLOK',
          'IEF',
        ],
        constraints: {
          asset_diversification_control: 'none',
          target_volatility: 100,
          lookback_period: 5,
          max: 30,
          players_max: {
            TLT: 50,
            GLD: 50,
            PFIX: 50,
            IEF: 50,
            XLE: 50,
            BLOK: 50,
            USDU: 50,
          },
        },
      },
    ],
  },
  {
    name: 'Only ETF\'s',
    code: 'only-etfs',
    icon: 'i-lucide-list',
    subtext: 'ETF only portfolio. No leveraged or inverse ETF\'s',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'PPA',
          'XLE',
          'XLV',
          'SMH',
          'PFIX',
          'SVOL',
          'GLD',
          'USDU',
          'IEF',
          'TLT',
          'VOX',
          'XLY',
          'FNGS',
        ],
        constraints: {
          asset_diversification_control: 'none',
          target_volatility: 100,
          max_number_of_players: 5,
          max: 30,
        },
      },
    ],
  },
  {
    name: 'Nasdaq 100 stocks',
    code: 'nasdaq-100-stocks',
    icon: 'i-lucide-list',
    subtext: 'Stocks that make up the Nasdaq 100 index',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: tickers.nasdaq,
        constraints: {
          max: 20,
          lifetime_risk_control: 'yes',
        },
      },
    ],
  },
  {
    name: 'S&P 100 stocks',
    code: 'snp-100-stocks',
    icon: 'i-lucide-list',
    subtext: 'Stocks that make up the S&P 100 index',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: tickers.snp,
        constraints: {
          max: 20,
          lifetime_risk_control: 'yes',
        },
      },
    ],
  },
]

const strategyTeams = [
  {
    name: 'UMAi Conservative Portfolio',
    code: 'umai-conservative-portfolio',
    icon: 'i-lucide-list',
    subtext:
      'Conservative Portfolio consisting of multiple strategies competing with each other for the right to manage funds in the portfolio. Targets a 7% standard deviation. None of the strategies contain inverse or leveraged ETF\'s.',
    versions: [
      {
        label: 'v3',
        code: 0,
        tickers: [],
        strategyIds: [28, 32, 41, 44, 39, 53, 33],
        constraints: {
          target_volatility: 4,
          max_number_of_players: 5,
          players_max: { 41: 100, 53: 100 },
        },
      },
      {
        label: 'v2 - w/o Leveraged/ Inverse ETF\'s',
        code: 1,
        tickers: [],
        strategyIds: [28, 32, 33, 41, 44],
        constraints: {
          target_volatility: 7,
          players_max: { 41: 100 },
        },
      },
      {
        label: 'v1 - Legacy',
        code: 2,
        tickers: [],
        strategyIds: [2, 6, 8, 9, 11, 12, 22],
        constraints: {
          target_volatility: 5,
          lifetime_risk_control: 'yes',
          max: 100,
        },
      },
    ],
  },
  {
    name: 'UMAi Moderate Portfolio',
    code: 'umai-moderate-portfolio',
    icon: 'i-lucide-list',
    subtext:
      'Moderate Portfolio consisting of multiple strategies competing with each other for the right to manage funds in the portfolio. Targets a 10% standard deviation. Some of the strategies do include inverse and leveraged ETF\'s.',
    versions: [
      {
        label: 'v1',
        code: 0,
        tickers: [],
        strategyIds: [28, 32, 33, 41, 44, 39, 53],
        constraints: {
          target_volatility: 7,
          max_number_of_players: 5,
          players_max: { 32: 100, 41: 100, 53: 100 },
        },
      },
    ],
  },
  {
    name: 'UMAi Growth Portfolio',
    code: 'umai-growth-portfolio',
    icon: 'i-lucide-list',
    subtext:
      'Growth Portfolio consisting of multiple strategies competing with each other for the right to manage funds in the portfolio. Targets a 20% standard deviation. Some of the strategies do include inverse and leveraged ETF\'s.',
    versions: [
      {
        label: 'v1',
        code: 0,
        tickers: [],
        strategyIds: [28, 41, 44, 39, 53],
        constraints: {
          target_volatility: 100,
          max_number_of_players: 5,
          players_max: { 41: 100, 53: 100 },
        },
      },
    ],
  },
  {
    name: 'UMAi Moderate - Leveraged ETFs',
    code: 'umai-moderate-leveraged-etfs',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'v4',
        code: 0,
        tickers: [],
        strategyIds: [28, 29, 32, 33, 38, 41, 39, 53],
        constraints: {
          max_number_of_players: 5,
          players_max: { 29: 100, 33: 0, 41: 100, 53: 100 },
        },
      },
      {
        label: 'v3 - UX',
        code: 1,
        tickers: [],
        strategyIds: [28, 29, 32, 33, 38, 41],
        constraints: {
          players_max: { 29: 100, 41: 100 },
        },
      },
      {
        label: 'v2 - MTE',
        code: 2,
        tickers: [],
        strategyIds: [2, 11, 12, 22, 28, 29, 32, 33, 38, 41],
        constraints: {
          players_max: { 29: 100, 41: 100 },
        },
      },
    ],
  },
  {
    name: 'UMAi Growth - Leveraged ETFs',
    code: 'umai-growth-leveraged-etfs',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'v4',
        code: 0,
        tickers: [],
        strategyIds: [29, 33, 32, 38, 41, 53, 39],
        constraints: {
          max: 100,
          target_volatility: 100,
          max_number_of_players: 5,
          players_max: { 32: 30, 33: 0, 39: 0 },
        },
      },
      {
        label: 'v3 - UX',
        code: 1,
        tickers: [],
        strategyIds: [28, 29, 32, 33, 38, 41],
        constraints: {
          target_volatility: 100,
          players_max: { 29: 100, 32: 5, 33: 5, 41: 100 },
        },
      },
      {
        label: 'v2 - MTE',
        code: 2,
        tickers: [],
        strategyIds: [2, 11, 12, 22, 28, 29, 32, 33, 38, 41],
        constraints: {
          target_volatility: 100,
          players_max: { 29: 100, 32: 5, 33: 5, 2: 0, 41: 100 },
        },
      },
      {
        label: 'v1 - Legacy',
        code: 3,
        tickers: [],
        strategyIds: [2, 6, 8, 9, 11, 12, 13, 22],
        constraints: {
          target_volatility: 20,
          lifetime_risk_control: 'yes',
          max: 100,
        },
      },
    ],
  },
  {
    name: 'UMAi Aggressive - Leveraged ETFs & Crypto',
    code: 'umai-aggressive-leveraged-etfs-crypto',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [],
        strategyIds: [51, 38, 29, 53],
        constraints: {
          max: 100,
          target_volatility: 100,
          trend_risk_control: 'no',
          players_max: { 53: 0 },
        },
      },
    ],
  },
  {
    name: 'All Strategies',
    code: 'all-strategies',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [],
        constraints: {
          max: 30,
          lifetime_risk_control: 'yes',
        },
      },
    ],
  },
]

const agentTeams = [
  {
    name: '1x ETF and Stock Rotator',
    code: '1x-etf-and-stock-rotator',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'GLD',
          'SH',
          'XLU',
          'XLV',
          'IEF',
          'TLT',
          'XLV',
          'XLU',
          'TBT',
          'DBC',
          'XAR',
          'COST',
          'DLTR',
          'MSFT',
          'NVDA',
          'QQQ',
          'TLT',
          'DG',
          'DHR',
          'MA',
          'NOC',
          'TJX',
          'UNH',
          'XLU',
          'DBC',
          'DVN',
          'PSQ',
          'SLV',
          'SPY',
          'TBT',
        ],
        constraints: {
          max_number_of_players: 2,
          lifetime_risk_control: 'yes',
          max: 50,
        },
      },
    ],
  },
  {
    name: '3x ETF and Stock Rotator',
    code: '3x-etf-and-stock-rotator',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'SQQQ',
          'TQQQ',
          'DG',
          'GLD',
          'SDS',
          'SH',
          'SPXL',
          'SPXS',
          'TJX',
          'TMF',
          'XLU',
          'XLV',
        ],
        constraints: {
          max_number_of_players: 2,
          max: 50,
          resample_frequency: 'D',
          how_often_to_optimize: 'W',
          lifetime_risk_control: 'yes',
        },
      },
    ],
  },
  {
    name: 'Defensive ETF Rotator',
    code: 'defensive-etf-rotator',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'IEF',
          'TLT',
          'GLD',
          'SH',
          'XAR',
          'XLU',
          'XLV',
          'SDS',
          'SH',
          'TBT',
          'DBC',
        ],
        constraints: {
          target_volatility: 10,
          max_number_of_players: 2,
          lifetime_risk_control: 'yes',
          max: 50,
        },
      },
    ],
  },
  {
    name: 'Only One',
    code: 'only-one ',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'COST',
          'DLTR',
          'IEF',
          'MSFT',
          'NVDA',
          'QQQ',
          'TLT',
          'DG',
          'DHR',
          'GLD',
          'MA',
          'NOC',
          'SH',
          'TJX',
          'UNH',
          'XAR',
          'XLU',
        ],
        constraints: {
          target_volatility: 10,
          max_number_of_players: 1,
          lifetime_risk_control: 'yes',
          max: 100,
        },
      },
    ],
  },
  {
    name: 'ESG / Sharia Rotator',
    code: 'esg-sharia-rotator',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'ADBE',
          'AMD',
          'BIIB',
          'MSFT',
          'NXPI',
          'ROST',
          'TSLA',
          'WDAY',
          'ABT',
          'COP',
          'CRM',
          'EL',
          'EMR',
          'EOG',
          'ETN',
          'GLD',
          'JCI',
          'NKE',
          'SLV',
          'SYK',
          'TJX',
          'TMO',
        ],
        constraints: {
          max_number_of_players: 2,
          lifetime_risk_control: 'yes',
          max: 50,
        },
      },
    ],
  },
]

const c2StrategyTeams = [
  {
    name: 'Blind-folded Chimp',
    code: 'blind-folded-chimp',
    icon: 'i-emojione-monotone-monkey',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [],
        constraints: {
          lifetime_risk_control: 'yes',
          start_date: '2016-01-01',
        },
      },
    ],
  },
  {
    name: 'Veteran Stock Pickers',
    code: 'veteran-stock-pickers',
    icon: 'i-lucide-list',
    subtext:
      'Strategies from the C2 leaderboard that have a minimum history of 3 years and only trade in stocks. No options, no futures.',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [13202557, 30415311, 75800796, 104874116, 127764619],
        constraints: {
          start_date: '2007-01-01',
        },
      },
    ],
  },
  {
    name: 'Veteran 3x ETFs Swing',
    code: 'veteran-3x-etf-swing',
    icon: 'i-lucide-list',
    subtext:
      'Strategies from the C2 leaderboard that have a minimum history of 3 years and only trade in 3x ETF\'s. Both long and short.',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [117734561, 128265049, 105498828, 134694052, 138823996],
      },
    ],
  },
  {
    name: 'Veteran Futures Strategies',
    code: 'veteran-futures-strategies',
    icon: 'i-lucide-list',
    subtext:
      'Strategies from the C2 leaderboard that have a minimum history of 3 years and only trade in futures.',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          132148218, 128871252, 132148218, 105498679, 117216629, 125237603,
          102081384,
        ],
      },
    ],
  },
  {
    name: 'C2 Old-Timers (as of Sept 2023)',
    code: 'c2-old-timers-as-of-sept-2023',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          81877382, 131145247, 75800796, 13202557, 81128026, 124125457,
          30415311, 117734561, 128871252, 106187009, 131007885, 129134794,
          104874116, 125237603, 102427283, 129875048, 123479706, 130961820,
          128265049, 127841340, 118468911, 118633841, 115023400, 127764619,
          111648302, 117216629, 105498828, 120610209, 129575948, 130650608,
          120622361, 83242512, 125082757, 105498679, 124190857, 129373845,
          102081384, 128627295, 123937705, 123962173,
        ],
        constraints: {
          lifetime_risk_control: 'yes',
          start_date: '2016-01-01',
        },
      },
    ],
  },
]

const indianTickerTeams = [
  {
    name: 'Nifty 50 Stocks',
    code: 'nifty-50-stocks',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'HINDUNILVR.NS',
          'NESTLEIND.NS',
          'TITAN.NS',
          'TCS.NS',
          'INFY.NS',
          'BAJAJFINSV.NS',
          'CIPLA.NS',
          'HCLTECH.NS',
          'BAJAJ-AUTO.NS',
          'ASIANPAINT.NS',
          'HEROMOTOCO.NS',
          'POWERGRID.NS',
          'ULTRACEMCO.NS',
          'MARUTI.NS',
          'SHREECEM.NS',
          'DRREDDY.NS',
          'EICHERMOT.NS',
          'BRITANNIA.NS',
          'HDFC.NS',
          'BAJFINANCE.NS',
          'DIVISLAB.NS',
          'KOTAKBANK.NS',
          'SUNPHARMA.NS',
          'BPCL.NS',
          'ICICIBANK.NS',
          'SBILIFE.NS',
          'RELIANCE.NS',
          'HDFCLIFE.NS',
          'AXISBANK.NS',
          'GRASIM.NS',
          'SBIN.NS',
          'ITC.NS',
          'HDFCBANK.NS',
          'HINDALCO.NS',
          'LT.NS',
          'M&M.NS',
          'TATASTEEL.NS',
          'ONGC.NS',
          'BHARTIARTL.NS',
          'IOC.NS',
          'NTPC.NS',
          'INDUSINDBK.NS',
          'UPL.NS',
          'COALINDIA.NS',
        ],
        constraints: {
          target_volatility: 20,
          lifetime_risk_control: 'yes',
          max: 20,
        },
      },
    ],
  },
  {
    name: 'Nifty 200 Stocks',
    code: 'nifty-200-stocks',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'ABB.NS',
          'ACC.NS',
          'AUBANK.NS',
          'ABBOTINDIA.NS',
          'ADANIENSOL.NS',
          'ADANIENT.NS',
          'ADANIGREEN.NS',
          'ADANIPORTS.NS',
          'ADANIPOWER.NS',
          'ATGL.NS',
          'AWL.NS',
          'ABCAPITAL.NS',
          'ABFRL.NS',
          'ALKEM.NS',
          'AMBUJACEM.NS',
          'APOLLOHOSP.NS',
          'APOLLOTYRE.NS',
          'ASHOKLEY.NS',
          'ASIANPAINT.NS',
          'ASTRAL.NS',
          'AUROPHARMA.NS',
          'DMART.NS',
          'AXISBANK.NS',
          'BAJAJ-AUTO.NS',
          'BAJFINANCE.NS',
          'BAJAJFINSV.NS',
          'BAJAJHLDNG.NS',
          'BALKRISIND.NS',
          'BANDHANBNK.NS',
          'BANKBARODA.NS',
          'BANKINDIA.NS',
          'BATAINDIA.NS',
          'BERGEPAINT.NS',
          'BEL.NS',
          'BHARATFORG.NS',
          'BHEL.NS',
          'BPCL.NS',
          'BHARTIARTL.NS',
          'BIOCON.NS',
          'BOSCHLTD.NS',
          'BRITANNIA.NS',
          'CGPOWER.NS',
          'CANBK.NS',
          'CHOLAFIN.NS',
          'CIPLA.NS',
          'COALINDIA.NS',
          'COFORGE.NS',
          'COLPAL.NS',
          'CONCOR.NS',
          'COROMANDEL.NS',
          'CROMPTON.NS',
          'CUMMINSIND.NS',
          'DLF.NS',
          'DABUR.NS',
          'DALBHARAT.NS',
          'DEEPAKNTR.NS',
          'DELHIVERY.NS',
          'DEVYANI.NS',
          'DIVISLAB.NS',
          'DIXON.NS',
          'LALPATHLAB.NS',
          'DRREDDY.NS',
          'EICHERMOT.NS',
          'ESCORTS.NS',
          'NYKAA.NS',
          'FEDERALBNK.NS',
          'FORTIS.NS',
          'GAIL.NS',
          'GLAND.NS',
          'GODREJCP.NS',
          'GODREJPROP.NS',
          'GRASIM.NS',
          'FLUOROCHEM.NS',
          'GUJGASLTD.NS',
          'HCLTECH.NS',
          'HDFCAMC.NS',
          'HDFCBANK.NS',
          'HDFCLIFE.NS',
          'HAVELLS.NS',
          'HEROMOTOCO.NS',
          'HINDALCO.NS',
          'HAL.NS',
          'HINDPETRO.NS',
          'HINDUNILVR.NS',
          'HINDZINC.NS',
          'HONAUT.NS',
          'ICICIBANK.NS',
          'ICICIGI.NS',
          'ICICIPRULI.NS',
          'IDFCFIRSTB.NS',
          'ITC.NS',
          'INDIANB.NS',
          'INDHOTEL.NS',
          'IOC.NS',
          'IRCTC.NS',
          'IRFC.NS',
          'IGL.NS',
          'INDUSTOWER.NS',
          'INDUSINDBK.NS',
          'NAUKRI.NS',
          'INFY.NS',
          'INDIGO.NS',
          'IPCALAB.NS',
          'JSWENERGY.NS',
          'JSWSTEEL.NS',
          'JINDALSTEL.NS',
          'JIOFIN.NS',
          'JUBLFOOD.NS',
          'KOTAKBANK.NS',
          'L&TFH.NS',
          'LTTS.NS',
          'LICHSGFIN.NS',
          'LTIM.NS',
          'LT.NS',
          'LAURUSLABS.NS',
          'LICI.NS',
          'LUPIN.NS',
          'MRF.NS',
          'M&MFIN.NS',
          'M&M.NS',
          'MANKIND.NS',
          'MARICO.NS',
          'MARUTI.NS',
          'MFSL.NS',
          'MAXHEALTH.NS',
          'MSUMI.NS',
          'MPHASIS.NS',
          'MUTHOOTFIN.NS',
          'NHPC.NS',
          'NMDC.NS',
          'NTPC.NS',
          'NAVINFLUOR.NS',
          'NESTLEIND.NS',
          'OBEROIRLTY.NS',
          'ONGC.NS',
          'OIL.NS',
          'PAYTM.NS',
          'OFSS.NS',
          'POLICYBZR.NS',
          'PIIND.NS',
          'PAGEIND.NS',
          'PATANJALI.NS',
          'PERSISTENT.NS',
          'PETRONET.NS',
          'PIDILITIND.NS',
          'PEL.NS',
          'POLYCAB.NS',
          'POONAWALLA.NS',
          'PFC.NS',
          'POWERGRID.NS',
          'PRESTIGE.NS',
          'PGHH.NS',
          'PNB.NS',
          'RECLTD.NS',
          'RELIANCE.NS',
          'SBICARD.NS',
          'SBILIFE.NS',
          'SRF.NS',
          'MOTHERSON.NS',
          'SHREECEM.NS',
          'SHRIRAMFIN.NS',
          'SIEMENS.NS',
          'SONACOMS.NS',
          'SBIN.NS',
          'SAIL.NS',
          'SUNPHARMA.NS',
          'SUNTV.NS',
          'SYNGENE.NS',
          'TVSMOTOR.NS',
          'TATACHEM.NS',
          'TATACOMM.NS',
          'TCS.NS',
          'TATACONSUM.NS',
          'TATAELXSI.NS',
          'TATAMOTORS.NS',
          'TATAPOWER.NS',
          'TATASTEEL.NS',
          'TTML.NS',
          'TECHM.NS',
          'RAMCOCEM.NS',
          'TITAN.NS',
          'TORNTPHARM.NS',
          'TORNTPOWER.NS',
          'TRENT.NS',
          'TRIDENT.NS',
          'TIINDIA.NS',
          'UPL.NS',
          'ULTRACEMCO.NS',
          'UNIONBANK.NS',
          'UBL.NS',
          'MCDOWELL-N.NS',
          'VBL.NS',
          'VEDL.NS',
          'IDEA.NS',
          'VOLTAS.NS',
          'WHIRLPOOL.NS',
          'WIPRO.NS',
          'YESBANK.NS',
          'ZEEL.NS',
          'ZOMATO.NS',
          'ZYDUSLIFE.NS',
        ],
        constraints: {
          target_volatility: 20,
          lifetime_risk_control: 'yes',
          max: 20,
        },
      },
    ],
  },
  {
    name: 'Worst Stocks',
    code: 'worst-stocks',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'COX&KINGS.NS',
          'MCLEODRUSS.NS',
          'RCOM.NS',
          'RELCAPITAL.NS',
          'MANPASAND.NS',
          'RHFL.NS',
          'RPOWER.NS',
          'SPTL.NS',
          'JETAIRWAYS.NS',
          'RELINFRA.NS',
          'COFFEEDAY.NS',
          'YESBANK.NS',
          'ARVIND.NS',
          'SIMPLEXINF.NS',
          'SORILINFRA.NS',
          'EVEREADY.NS',
          'HEG.NS',
          'YAARI.NS',
          'SREINFRA.NS',
          'IBULHSGFIN.NS',
          'SHANKARA.NS',
          'IDEA.NS',
          'TEJASNET.NS',
          'ZEEMEDIA.NS',
        ],
        constraints: {
          target_volatility: 20,
          lifetime_risk_control: 'yes',
          max: 20,
        },
      },
    ],
  },
  {
    name: 'Curated Stocks',
    code: 'indian-curated-stocks',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          'HINDUNILVR.NS',
          'TCS.NS',
          'INFY.NS',
          'CIPLA.NS',
          'POWERGRID.NS',
          'ASIANPAINT.NS',
          'HDFC.NS',
          'RELIANCE.NS',
          'HDFCBANK.NS',
          'IOC.NS',
          'NTPC.NS',
          'AXISBANK.NS',
          'LT.NS',
          'DRREDDY.NS',
          'EICHERMOT.NS',
          'MARUTI.NS',
          'SUNPHARMA.NS',
          'DMART.NS',
          'TATAELXSI.NS',
          'TATAMOTORS.NS',
        ],
        constraints: {
          target_volatility: 20,
          lifetime_risk_control: 'yes',
          max: 20,
        },
      },
    ],
  },
  {
    name: 'Indian Mutual Funds',
    code: 'indian-mutual-funds',
    icon: 'i-lucide-list',
    subtext: '',
    versions: [
      {
        label: 'Version 1',
        code: 0,
        tickers: [
          '0P0000XVTL.BO',
          '0P0000XW0O.BO',
          '0P00011MAT.BO',
          '0P0000XVUH.BO',
          '0P0000PTGR.BO',
          '0P0000XW1B.BO',
          '0P0000YWL1.BO',
          '0P00015I1S.BO',
          '0P00005VCJ.BO',
          '0P00017844.BO',
        ],
        constraints: {
          target_volatility: 20,
          lifetime_risk_control: 'yes',
          max: 20,
        },
      },
    ],
  },
]

const teams = computed(() => {
  {
    const teams = {
      ticker: props.exchange == 'india' ? indianTickerTeams : tickerTeams,
      strategy: strategyTeams,
      agent: agentTeams,
      c2_strategy: c2StrategyTeams,
    }

    return teams[props.playerType]
  }
})

const setPlayers = () => {
  const team = selectedTeam.value?.versions[selectedVersion.value?.code]

  let players = []

  if (props.playerType === 'ticker') {
    if (selectedTeam.value?.code === 'blind-folded-chimp') {
      setBlindChimpTickers()
    }

    players = team.tickers.map(ticker => ({
      uuid: uuidv4(),
      id: ticker,
      label: ticker,
      type: 'ticker',
      min: 0,
      max: team?.constraints?.max || 20,
    }))
  }

  if (props.playerType === 'strategy') {
    players = team.tickers.map(strategy => ({
      uuid: uuidv4(),
      id: strategy.id,
      name: strategy.name,
      label: strategy.name,
      type: 'strategy',
      min: 0,
      max: team?.constraints?.max || 30,
    }))
  }

  if (props.playerType === 'agent') {
    players = team.tickers.map(ticker => ({
      uuid: uuidv4(),
      id: ticker,
      name: ticker,
      label: ticker,
      type: 'agent',
      min: 0,
      max: team?.constraints?.max || 40,
    }))
  }

  if (props.playerType === 'c2_strategy') {
    if (selectedTeam.value?.code === 'blind-folded-chimp') {
      setBlindChimpTickers()
    }
    players = team.tickers.map(strategy => ({
      uuid: uuidv4(),
      id: strategy,
      name: strategy,
      label: strategy,
      type: 'c2_strategy',
      min: 0,
      max: team?.constraints?.max || 30,
    }))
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

const onSelectVersion = (version, toggle) => {
  toggle()
  selectedVersion.value = version
  setPlayers()
}

const setBlindChimpTickers = () => {
  let numberOfPlayers = 10
  let _tickers = [...tickers.nasdaq, ...tickers.snp]

  if (props.playerType === 'c2_strategy') {
    numberOfPlayers = 50
    _tickers = [...tickers.c2]
  }

  const players = []

  while (players.length < numberOfPlayers) {
    const randomIndex = Math.floor(Math.random() * _tickers.length)
    if (!players.includes(_tickers[randomIndex])) {
      players.push(_tickers[randomIndex])
    }
  }

  const index = teams.value.findIndex(
    team => team.code === 'blind-folded-chimp',
  )
  const blindChimp = teams.value[index]?.versions[selectedVersion.value?.code]

  blindChimp.tickers = players
}

const preloadPlayersFromQueryString = (allMTEStrategies, allUxStrategies) => {
  if (query?.players) {
    const queryPlayers = query?.players.toString().split('|')
    const players = []

    if (query?.player_type === 'strategy') {
      queryPlayers.forEach((player) => {
        if (query?.player_type !== 'strategy') {
          return
        }

        const id = parseInt(player.split(',')[0])

        const strategy = allMTEStrategies.find(p => p.id === id)

        players.push({
          uuid: uuidv4(),
          id,
          name: strategy.name,
          label: strategy.name,
          type: 'strategy',
          min: player.split(',')[1] || 0,
          max: player.split(',')[2] || 30,
        })
      })
      emit('players', players)
    }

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

onMounted(async () => {
  const allMTEStrategies = await fetchAllStrategies('strategy')
  const allUxStrategies = await fetchAllStrategies('uxwp_strategies')

  strategyTeams.map(team =>
    team.versions.map((version) => {
      if (team.code === 'all-strategies') {
        version.tickers = allMTEStrategies
        return version
      }

      version.tickers = allMTEStrategies.filter(strategy =>
        version?.strategyIds.includes(strategy.id),
      )
      return version
    }),
  )

  if (!props.isQueryConstraintsLoaded) {
    preloadPlayersFromQueryString(allMTEStrategies, allUxStrategies)
  }
})
</script>
