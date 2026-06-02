<script setup lang="ts">
</script>

<template>
  <ReportPageTemplate
    disable-toggle
    title="Disclaimer — Important Information"
    subtitle="For Investment Professional Use Only. Not for distribution to retail investors."
  >
    <template #content>
      <div class="space-y-2 text-xs">
        <p>
          MyStockDNA is intended solely for use by investment professionals and is not intended for retail investors or the general public. This report is published by MyStockDNA and is provided for informational and analytical purposes only. It does not constitute investment advice, a recommendation, or an offer to buy or sell any security, nor does it consider the circumstances of any specific individual, account, or plan.
        </p>

        <h3 class="section-subheading mt-2!">
          Hypothetical and Backtested Performance
        </h3>
        <p>
          All performance results and portfolio analysis shown in this report are hypothetical, simulated model results derived from historical market data and model portfolio rules. They do not represent actual trading and have inherent limitations. Historical or hypothetical performance does not guarantee future results. No representation is made that any account will or is likely to achieve results similar to those shown, or that any model will achieve its objectives.
          Hypothetical model returns:
        </p>
        <ul class="section-list ml-4!">
          <li>Are calculated with the full benefit of hindsight.</li>
          <li>May not reflect material economic and market factors (such as liquidity constraints, market impact, changing spreads, and execution uncertainty) that could affect actual results.</li>
          <li>Do not reflect advisory fees, custodial costs, commissions, taxes, transaction costs, or trading slippage, all of which would reduce returns.</li>
          <li>Actual performance of any implemented strategy may be lower or higher than the hypothetical results and may differ materially due to timing, implementation decisions, fees and expenses, and real-world market conditions.</li>
        </ul>

        <h3 class="section-subheading mt-2!">
          Backtesting Limitations and Biases
        </h3>
        <p>
          Backtested performance is based on historical data and should not be considered indicative of future performance. Backtests are subject to various biases and limitations, including but not limited to:
        </p>
        <ul class="section-list ml-4!">
          <li>Look-ahead bias: Use of information in a backtest that would not have been available at the time of a hypothetical decision.</li>
          <li>Survivor bias: Exclusion of securities that were delisted, acquired, or went bankrupt (for example, omitting Sears or Circuit City), which can overstate historical results.</li>
        </ul>
        <p>
          While it is impossible to eliminate all bias in back-tested models, MyStockDNA may use internal robustness checks (such as "blind-folded chimp" or "chaos monkey" style tests) in an effort to reduce and understand forward bias in its models. These efforts do not remove the inherent limitations of backtesting.
        </p>

        <h3 class="section-subheading mt-2!">
          Nature of Services; No Investment Advice or Portfolio Management
        </h3>
        <p>
          MyStockDNA is an internet-based publication and is not registered as an investment adviser with any federal or state regulatory authority, nor is it registered as a broker-dealer or in any other regulatory capacity. To the extent applicable, MyStockDNA relies on the "publisher's exclusion" under the Investment Advisers Act of 1940 and similar state laws.
          The content provided by MyStockDNA, including all models, rankings, fact sheets, and analyses:
        </p>
        <ul class="section-list ml-4!">
          <li>Is impersonal and objective in nature.</li>
          <li>Is not tailored to the investment objectives, financial situation, tax status, or needs of any individual investor, account, or plan.</li>
          <li>Does not constitute investment advisory, supervisory, or portfolio management services, and does not include ongoing monitoring of any user's holdings or needs.</li>
        </ul>
        <p>MyStockDNA does not provide:</p>
        <ul class="section-list ml-4!">
          <li>Individualized recommendations or suitability determinations.</li>
          <li>Investment implementation, trade execution, or rebalancing services.</li>
          <li>Ongoing review or monitoring of any user's portfolio.</li>
        </ul>
        <p>
          Any decision to implement a model or act upon any information in this report, including security selection, position sizing, trading, and timing, is the sole responsibility of the investment professional. The investment professional is responsible for determining suitability for any client, considering the client's objectives, risk tolerance, time horizon, liquidity needs, tax situation, legal and regulatory constraints, and any other relevant circumstances.
        </p>

        <h3 class="section-subheading mt-2!">
          Investment Risks
        </h3>
        <p>
          All investing involves risk, including the possible loss of principal. Models may underperform benchmarks and may produce negative results. Risks associated with securities and strategies that may appear in MyStockDNA models include, but are not limited to:
        </p>
        <ul class="section-list ml-4!">
          <li>Equity Risk: Common stocks are subject to market risk, including economic downturns and deterioration in the financial condition or perceived prospects of issuers or the broader equity market.</li>
          <li>Sector Concentration Risk: Models concentrated in particular sectors or industries have less diversification and may be more volatile due to sector-specific events or trends.</li>
          <li>Volatility Risk: The value of securities selected by a model may be subject to steep declines or high volatility due to changes in fundamentals, sentiment, or market conditions.</li>
          <li>Commodity-Related Risk: Exposure to commodities or commodity-related securities can increase volatility and sensitivity to interest rates, weather, natural disasters, disease, embargoes, tariffs, and geopolitical or regulatory events.</li>
          <li>ETF Risk: When a model includes investment companies such as ETFs, investors indirectly bear their fees and expenses. ETF shares may trade at a premium or discount to net asset value, may lack active trading markets, and may be subject to trading halts. A model has no control over the investment decisions or risks taken by underlying funds.</li>
          <li>Interest Rate Risk: Rising interest rates typically cause bond prices to fall. In an environment of historically low rates, the potential for losses from rate increases may be elevated.</li>
          <li>Inverse ETF Risk: Inverse or "short" ETFs seek to deliver the opposite of a benchmark's daily return, often using derivatives and sometimes leverage. Holding such ETFs longer than one day can lead to outcomes that diverge significantly from the inverse of the benchmark's cumulative return, especially in volatile markets.</li>
          <li>Leveraged ETF Risk: Leveraged ETFs amplify gains and losses and "reset" daily, so their multi-day performance may differ significantly from the leveraged multiple of the benchmark over the same period.</li>
          <li>Tracking Risk: ETFs and other index-tracking vehicles may not perfectly replicate the performance of the underlying index due to fees, sampling, and trading costs.</li>
          <li>Turnover Risk: Models that reconstitute or rebalance frequently may incur high portfolio turnover, leading to higher transaction costs and increased taxable distributions, which can adversely affect net returns.</li>
        </ul>

        <h3 class="section-subheading mt-2!">
          Affiliations and Ownership
        </h3>
        <p>
          Common ownership exists between MyStockDNA and AIAlpha. This affiliation is disclosed in AIAlpha's Form ADV. MyStockDNA is otherwise independent and is not affiliated with, sponsored by, or endorsed by any mutual fund, annuity, exchange-traded fund sponsor, or their affiliates.
        </p>

        <h3 class="section-subheading mt-2!">
          Representations, Warranties, and Limitation of Liability
        </h3>
        <p>
          Any and all information provided by MyStockDNA, or derived from its website and publications, is provided "as is." MyStockDNA makes no express or implied warranties, including any warranties of accuracy, completeness, timeliness, merchantability, fitness for a particular purpose, or non-infringement.
        </p>
        <p>
          MyStockDNA and its affiliates, directors, officers, employees, agents, and representatives shall not be liable for any direct, indirect, consequential, incidental, punitive, special, or exemplary damages, or for any loss of profits, revenue, or data, arising out of the use of or reliance upon any MyStockDNA content, whether in contract, tort, negligence, strict liability, or otherwise. To the extent liability cannot be disclaimed under applicable law, MyStockDNA's aggregate liability to any subscriber shall be limited to direct and actual damages not exceeding the total fees paid by that subscriber to MyStockDNA for the relevant service.
        </p>
        <p>Without limitation, MyStockDNA shall not be responsible or liable for any losses or damages related to:</p>
        <ol class="section-list ml-4! list-decimal">
          <li>Any decline in market value or loss of any investment.</li>
          <li>A user's inability to access, or delay in accessing, MyStockDNA's website or materials.</li>
          <li>Any absence, error, or omission in MyStockDNA's content.</li>
          <li>MyStockDNA's failure to deliver, or delay in delivering, any material.</li>
          <li>Any error or interruption in the transmission of information.</li>
        </ol>
        <p>
          By accessing or using MyStockDNA's website, models, or reports, you acknowledge and agree to this disclaimer, including the limitations of liability and intellectual property restrictions, and you accept that you are solely responsible for all investment decisions, implementation, and outcomes.
        </p>
      </div>
    </template>
  </ReportPageTemplate>
</template>
