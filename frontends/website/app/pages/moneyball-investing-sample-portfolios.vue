<template>
  <div class="container">
    <PortfolioHeader
      title="Moneyball Investing: Sample Portfolios"
      icon="i-lucide-book-marked"
      icon-class="text-4xl"
    >
      <template #description>
        <p>
          The following portfolios are examples referenced throughout the book.
          To view the portfolio performance, click the provided link and select
          "Optimize" to see the current results.
        </p>

        <ul class="ml-12 list-disc">
          <li>
            If you are considering implementing these strategies in your own
            accounts, please consult the execution notes for guidance.
          </li>
          <li>
            Contact any of our empaneled advisors
            <NuxtLink
              class="text-blue-500 transition-all duration-300 hover:text-blue-700"
              to="/partners"
            >
              here
            </NuxtLink>
            for access to any of the advanced portfolios.
          </li>

          <li>
            For the fixed-weight portfolios, the optimization feature has been
            disabled by setting the minimum and maximum weights to be the same.
          </li>
          <li>
            Please note that the results displayed on the website may differ
            from the graphs in the book, as the website updates its data daily.
          </li>
        </ul>
      </template>
    </PortfolioHeader>

    <div class="mt-8 w-full overflow-x-auto">
      <table
        class="relative table w-full table-auto rounded-lg bg-white shadow-md ring-1 ring-gray-200"
      >
        <thead>
          <tr class="bg-gray-100 text-xs text-gray-700">
            <th
              v-for="(chapterHeader, index) in chapterHeaders"
              :key="index"
              class="group relative space-x-1 whitespace-nowrap p-2 text-left"
              :class="chapterHeader?.class"
            >
              {{ chapterHeader.columnName }}
            </th>
          </tr>
        </thead>
        <tbody class="relative text-sm text-gray-700">
          <tr
            v-for="(chapter, index) in chapters"
            :key="index"
            class="text-left align-top transition-all duration-300 hover:bg-gray-50"
          >
            <td class="flex flex-col p-2">
              <span class="font-bold md:font-normal">{{ chapter.name }}</span>
              <span class="text-xs font-bold md:text-sm md:font-normal">
                {{ chapter?.nameSubtext }}
              </span>
              <UButton
                :to="chapter.portfolioLink"
                target="_blank"
                icon="i-lucide-external-link"
                color="info"
                variant="link"
                size="xs"
                class="mt-2"
                rel="nofollow noopenner"
              />
              <ul class="mt-4 ml-2 list-disc md:hidden">
                <li
                  v-for="(
                    portfolioMix, portfolioMixIndex
                  ) in chapter.portfolioMix"
                  :key="portfolioMixIndex"
                >
                  {{ portfolioMix }}
                </li>
              </ul>
            </td>
            <td class="hidden p-2 md:table-cell">
              <ul class="ml-4 list-disc">
                <li
                  v-for="(
                    portfolioMix, portfolioMixIndex
                  ) in chapter.portfolioMix"
                  :key="portfolioMixIndex"
                >
                  {{ portfolioMix }}
                </li>
              </ul>
            </td>
            <td class="p-2">
              <ul class="ml-4 list-disc">
                <li
                  v-for="(note, noteIndex) in chapter.notesForExecution"
                  :key="noteIndex"
                >
                  {{ note }}
                </li>
              </ul>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
const chapterHeaders = [
  { columnName: 'Chapter', class: 'w-1/5 hidden  md:table-cell' },
  { columnName: 'Chapter & Portfolio Mix', class: 'w-1/5 md:hidden' },
  { columnName: 'Portfolio Mix', class: 'w-1/5 hidden  md:table-cell' },
  { columnName: 'Notes for Execution', class: 'w-3/5' },
]

const chapters = [
  {
    name: 'Asset Diversification',
    nameSubtext: '(Equal Weighted)',
    portfolioMix: [
      '25% Stocks (SPY)',
      '25% Bonds (TLT)',
      '25% Gold (GLD)',
      '25% US Dollar (RDPIX)',
    ],
    portfolioLink:
      'https://mystockdna.com/darwin-4?resample_frequency=M&max_number_of_players=10&asset_diversification_control=none&lifetime_risk_control=false&trend_risk_control=false&lookback_period=24&risk_control_periods=24&target_volatility=15&sharpe_threshold=0&leverage=1&optimization_type=MRP&start_date=2005-01-01&chaos_monkey_percentage=0&how_often_to_optimize=Q&seasonality_risk_control=1&trend_risk_mechanism=pattern&risk_map=0.5,-0.2,0.5,-0.1,-0.1,0,-0.1,0,0.2,0,0.2,0&hmm_map=1,0,1,1,0,1&asset_volatility_control=false&portfolio_volatility_control=false&risk_control_setting=1&players=SPY,25,25,ticker|TLT,25,25,ticker|GLD,25,25,ticker|RDPIX,25,25,ticker&assets=&indicators=',
    notesForExecution: [
      'Remember to rebalance quarterly',
      'RDPIX is a mutual fund and was used to represent US dollar because it had history going back to 2007-2008. Replace with either UUP or USDU as the ETF equivalent',
    ],
  },
  {
    name: 'Asset Diversification',
    nameSubtext: '(55% in Stocks)',
    portfolioMix: [
      '55% Stocks (SPY)',
      '15% Bonds (TLT)',
      '15% Gold (GLD)',
      '15% US Dollar (RDPIX)',
    ],
    portfolioLink:
      'https://mystockdna.com/darwin-4?resample_frequency=M&max_number_of_players=10&asset_diversification_control=none&lifetime_risk_control=false&trend_risk_control=false&lookback_period=24&risk_control_periods=24&target_volatility=15&sharpe_threshold=0&leverage=1&optimization_type=MRP&start_date=2005-01-01&chaos_monkey_percentage=0&how_often_to_optimize=Q&seasonality_risk_control=1&trend_risk_mechanism=pattern&risk_map=0.5,-0.2,0.5,-0.1,-0.1,0,-0.1,0,0.2,0,0.2,0&hmm_map=1,0,1,1,0,1&asset_volatility_control=false&portfolio_volatility_control=false&risk_control_setting=1&players=SPY,55,55,ticker|TLT,15,15,ticker|GLD,15,15,ticker|RDPIX,15,15,ticker&assets=&indicators=',
    notesForExecution: [
      'Remember to rebalance quarterly',
      'RDPIX is a mutual fund and was used to represent US dollar because it had history going back to 2007-2008. Replace with either UUP or USDU as the ETF equivalent',
    ],
  },
  {
    name: 'Asset Diversification',
    nameSubtext: '(50% in Stocks and 5% in Crypto)',
    portfolioMix: [
      '50% Stocks (SPY)',
      '15% Bonds (TLT)',
      '15% Gold (GLD)',
      '15% US Dollar (RDPIX)',
      '5% Crypto (GBTC)',
    ],
    portfolioLink:
      'https://mystockdna.com/darwin-4?resample_frequency=M&max_number_of_players=10&asset_diversification_control=none&lifetime_risk_control=false&trend_risk_control=false&lookback_period=24&risk_control_periods=24&target_volatility=15&sharpe_threshold=0&leverage=1&optimization_type=MRP&start_date=2005-01-01&chaos_monkey_percentage=0&how_often_to_optimize=Q&seasonality_risk_control=1&trend_risk_mechanism=pattern&risk_map=0.5,-0.2,0.5,-0.1,-0.1,0,-0.1,0,0.2,0,0.2,0&hmm_map=1,0,1,1,0,1&asset_volatility_control=false&portfolio_volatility_control=false&risk_control_setting=1&players=SPY,50,50,ticker|TLT,15,15,ticker|GLD,15,15,ticker|UUP,15,15,ticker|GBTC,5,5,ticker&assets=&indicators=',
    notesForExecution: [
      'Remember to rebalance quarterly',
      'RDPIX is a mutual fund and was used to represent US dollar because it had history going back to 2007-2008. Replace with either UUP or USDU as the ETF equivalent',
      'Replace GBTC with IBIT as the ETF representing Crypto. GBTC was used because of the longer history.',
    ],
  },
  {
    name: 'Sector Diversification',
    nameSubtext: '(Using ETFs)',
    portfolioMix: [
      '15% Bonds (TLT)',
      '15% Gold (GLD)',
      '15% US Dollar (RDPIX)',
      '55% Stocks (split across multiple sectors)',
    ],
    portfolioLink:
      'https://mystockdna.com/darwin-4?resample_frequency=M&max_number_of_players=10&asset_diversification_control=none&lifetime_risk_control=false&trend_risk_control=false&lookback_period=24&risk_control_periods=24&target_volatility=15&sharpe_threshold=0&leverage=1&optimization_type=MRP&start_date=2005-01-01&chaos_monkey_percentage=0&how_often_to_optimize=Q&seasonality_risk_control=1&trend_risk_mechanism=pattern&risk_map=0.5,-0.2,0.5,-0.1,-0.1,0,-0.1,0,0.2,0,0.2,0&hmm_map=1,0,1,1,0,1&asset_volatility_control=false&portfolio_volatility_control=false&risk_control_setting=1&players=XLK,35,30,ticker|XLV,2.5,5,ticker|XAR,5,5,ticker|XRT,2.5,5,ticker|PBJ,5,5,ticker|XLU,2.5,30,ticker|XLF,2.5,30,ticker|TLT,15,15,ticker|GLD,15,15,ticker|RDPIX,15,15,ticker&assets=&indicators=',
    notesForExecution: [
      'Remember to rebalance quarterly',
      'RDPIX is a mutual fund and was used to represent US dollar because it had history going back to 2007-2008. Replace with either UUP or USDU as the ETF equivalent.',
    ],
  },
  {
    name: 'Sector Diversification',
    nameSubtext: '(Using Stocks)',
    portfolioMix: [
      '15% Bonds (TLT)',
      '15% Gold (GLD)',
      '15% US Dollar (RDPIX)',
      '55% Stocks (split across the top 10 S&P and Nasdaq stocks by weight)',
    ],
    portfolioLink:
      'https://mystockdna.com/darwin-4?resample_frequency=M&max_number_of_players=10&asset_diversification_control=none&lifetime_risk_control=false&trend_risk_control=false&lookback_period=24&risk_control_periods=24&target_volatility=30&sharpe_threshold=0&leverage=1&optimization_type=MRP&start_date=2005-01-01&chaos_monkey_percentage=0&how_often_to_optimize=Q&seasonality_risk_control=1&trend_risk_mechanism=pattern&risk_map=0.5,-0.2,0.5,-0.1,-0.1,0,-0.1,0,0.2,0,0.2,0&hmm_map=1,0,1,1,0,1&asset_volatility_control=false&portfolio_volatility_control=false&risk_control_setting=1&players=AMZN,5,20,ticker|UNH,5,20,ticker|NVDA,5,20,ticker|AAPL,5,20,ticker|NFLX,5,20,ticker|GOOG,5,20,ticker|MSFT,5,20,ticker|COST,5,20,ticker|ADBE,5,20,ticker|TLT,15,15,ticker|GLD,15,15,ticker|RDPIX,15,15,ticker&assets=&indicators=',
    notesForExecution: [
      'Remember to rebalance quarterly',
      'RDPIX is a mutual fund and was used to represent US dollar because it had history going back to 2007-2008. Replace with either UUP or USDU as the ETF equivalent.',
    ],
  },
  {
    name: 'Time Diversification',
    portfolioMix: [
      '50% in Sector Diversification using ETFs',
      '50% in Monthly Rebalancing using Stocks',
    ],
    portfolioLink:
      'https://mystockdna.com/darwin-4?resample_frequency=M&max_number_of_players=10&asset_diversification_control=none&lifetime_risk_control=false&trend_risk_control=false&lookback_period=24&risk_control_periods=24&target_volatility=15&sharpe_threshold=0&leverage=1&optimization_type=MRP&start_date=2005-01-01&chaos_monkey_percentage=0&how_often_to_optimize=Q&seasonality_risk_control=1&trend_risk_mechanism=pattern&risk_map=0.5,-0.2,0.5,-0.1,-0.1,0,-0.1,0,0.2,0,0.2,0&hmm_map=1,0,1,1,0,1&asset_volatility_control=false&portfolio_volatility_control=false&risk_control_setting=1&players=XLK,17.5,17.5,ticker|XLV,1.75,1.75,ticker|XAR,2.5,2.5,ticker|XRT,1.75,1.75,ticker|PBJ,2.5,2.5,ticker|XLU,1.75,1.75,ticker|XLF,1.75,1.75,ticker|28,50,50,mte-strategy|TLT,7.5,7.5,ticker|GLD,7.5,7.5,ticker|RDPIX,7.5,7.5,ticker&assets=&indicators=',
    notesForExecution: [
      'This portfolio would be challenging to execute manually. Contact one of our empaneled advisors for access to the portfolio',
    ],
  },
  {
    name: 'Strategy Diversification',
    portfolioMix: ['Variable, with 3 money managers competing'],
    portfolioLink:
      'https://mystockdna.com/darwin-4?resample_frequency=M&max_number_of_players=10&asset_diversification_control=none&lifetime_risk_control=false&trend_risk_control=true&lookback_period=7&risk_control_periods=12&target_volatility=20&sharpe_threshold=0&leverage=1&optimization_type=MRP&start_date=2007-01-01&chaos_monkey_percentage=0&how_often_to_optimize=M&seasonality_risk_control=1&trend_risk_mechanism=pattern&risk_map=0.5,-0.2,0.5,-0.1,-0.1,0,-0.1,0,0.2,0,0.2,0&hmm_map=1,0,1,1,0,1&asset_volatility_control=true&portfolio_volatility_control=true&risk_control_setting=0&players=23,0,100,ux-wealth-strategy|3,0,0,ux-wealth-strategy|57,0,100,ux-wealth-strategy|70,0,0,ux-wealth-strategy|53,0,100,mte-strategy|39,0,0,mte-strategy&assets=&indicators=',
    notesForExecution: [
      'Contact one of our empaneled advisors for access to the portfolio',
    ],
  },
]
</script>
