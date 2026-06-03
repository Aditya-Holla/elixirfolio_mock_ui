# ElixirFolio

The consumer investing web app. You draft a team of players (assets). Darwin, the
coach, sets the lineup: sizing each position, managing risk, and keeping the
portfolio inside the drawdown the user can emotionally survive.

Tagline: "Stop picking stocks. Start building a team." Secondary: "Win by not losing."

This is a new Nuxt 3 app that `extends: ['../base']`, the same pattern as `website`
and `admin`. It reuses base auth (Google OAuth, cookie session), the base `$api`
client, and Pinia. It ships its own editorial theme (see `app/assets/styles/main.css`)
and looks nothing like the existing MyStockDNA website.

## Run

Per the repo `CLAUDE.md`, run inside the `app` Docker container:

```bash
docker compose exec -u cluebots app /usr/lib/node_modules/corepack/shims/pnpm \
  --filter @mystockdna/elixirfolio dev
```

## Screens

- `/onboarding` first-run risk capture (the drawdown limit is the key step)
- `/build` the draft room: ticker search, the offense/defense court, analysis card, roster, handoff
- `/hall-of-fame` famous investors' 13F lineups, copy or cherry-pick into the roster
- `/portfolio` the live team after Darwin sizes it: value, drawdown budget, posture, lineup, coach activity
- `/coach-activity` the full plain-English log of Darwin's decisions
- `/settings` edit the drawdown limit, manage the subscription, link a brokerage (stub)

## How the engine is wired (real vs stubbed)

The backend Darwin engine is the source of truth. We call the existing endpoints
and render the results; we never reimplement Darwin or the clustering math.

**Real engine calls** (`composables/useDarwinEngine.ts`):

- `POST /optimize/darwin-v5` runs an optimization, returns an `optimization_id` and
  sized allocations. Sent with `request_originated_from: 'elixirfolio'`.
- `POST /optimize/darwin-v5/player-analysis` returns the per-player analytics bundle
  (`players[]` + `quadrant.points[]`) that powers the court. It needs an
  `optimization_id`, so the Build screen runs a background optimization whenever the
  roster changes to refresh the analytics. "Coach my team" is the same call, bounded
  by the user's drawdown limit.

**The drawdown wiring** (`composables/useRiskMapping.ts`): the single most important
behavioral feature. The onboarding drawdown limit (5 to 40 percent) maps to the v5
optimization parameters `target_portfolio_volatility` (about half the drawdown limit)
and `risk_level_for_optimization`. Every optimization this user runs carries these,
so the limit is the hard boundary Darwin manages to.

**Stubbed, clearly commented, easy to swap:**

- Risk profile persistence: the existing user-settings API only accepts a fixed set
  of boolean flags, so the drawdown limit is persisted in localStorage for now
  (`stores/riskProfile.ts`) and injected into every optimization. Swap for a profile
  column when one exists.
- Payments/subscription (`stores/subscription.ts`): a mock flag, no Stripe call yet.
- 13F / Hall of Fame data (`composables/useHallOfFame.ts`): the API exposes no 13F
  endpoint, so a seed dataset stands in. Copying a lineup runs real player-analysis.
- Mock analytics fallback (`composables/analysis/useMockAnalytics.ts`): when the live
  engine is unreachable (local preview, no session), the court still plots believable,
  deterministic players. The UI labels these as "Sample scores" / "Preview figures".
- Performance series and per-rebalance coach activity (`composables/usePortfolioModel.ts`):
  derived from the latest optimization output and labelled as illustrative, until the
  engine exposes them directly.
