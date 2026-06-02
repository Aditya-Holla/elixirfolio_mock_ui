interface Position {
  symbol: string
  position: number
  marketPrice: number
  averageCost: number
}

interface SymbolAllocationItem {
  symbol: string
  allocation: number
}

interface StrategyAllocation {
  targetAllocation: number
  allocations: SymbolAllocationItem[]
}

interface Trade {
  ticker_symbol: string
  action: string
  quantity: number
  current_quantity: number
  target_quantity: number
  latest_price: number
  scaled_allocation: number
}

export function useTradeCalculator() {
  function calculateTrades(
    positions: Position[],
    allocations: StrategyAllocation[],
    netLiquidation: number,
    priceMap: Record<string, number>,
  ): Trade[] {
    // 1. Aggregate scaled allocations per symbol across all strategies
    const scaledAllocations: Record<string, number> = {}

    for (const strategy of allocations) {
      for (const item of strategy.allocations) {
        // item.allocation is already a decimal (e.g. 0.0512 for 5.12%)
        const scaled = (strategy.targetAllocation / 100) * item.allocation
        scaledAllocations[item.symbol] = (scaledAllocations[item.symbol] || 0) + scaled
      }
    }

    // 2. Build position map by symbol
    const positionMap: Record<string, Position> = {}
    for (const pos of positions) {
      if (pos.symbol && pos.symbol !== 'N/A') {
        positionMap[pos.symbol] = pos
      }
    }

    const trades: Trade[] = []
    const processedSymbols = new Set<string>()

    // 3. Process symbols that are in allocations
    for (const [symbol, scaledAllocation] of Object.entries(scaledAllocations)) {
      processedSymbols.add(symbol)

      const price = priceMap[symbol]
      if (!price || price <= 0) continue

      const targetValue = scaledAllocation * netLiquidation
      const targetQuantity = Math.floor(targetValue / price)
      const currentQuantity = positionMap[symbol]?.position || 0
      const difference = targetQuantity - currentQuantity

      if (difference === 0) continue

      trades.push({
        ticker_symbol: symbol,
        action: difference > 0 ? 'BUY' : 'SELL',
        quantity: Math.abs(difference),
        current_quantity: currentQuantity,
        target_quantity: targetQuantity,
        latest_price: price,
        scaled_allocation: scaledAllocation,
      })
    }

    // 4. Positions not in allocations → SELL entire quantity
    for (const pos of positions) {
      if (pos.symbol && pos.symbol !== 'N/A' && !processedSymbols.has(pos.symbol) && pos.position > 0) {
        trades.push({
          ticker_symbol: pos.symbol,
          action: 'SELL',
          quantity: pos.position,
          current_quantity: pos.position,
          target_quantity: 0,
          latest_price: priceMap[pos.symbol] || pos.marketPrice || pos.averageCost,
          scaled_allocation: 0,
        })
      }
    }

    return trades
  }

  return { calculateTrades }
}
