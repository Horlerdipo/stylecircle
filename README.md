# Style Circle

**Try it on. Ask the circle. Buy the yes.**

Style Circle turns virtual try-on into a group decision. A shopper tries on a
garment, shares the look with friends, and buys only after the circle votes and
comments. The confidence delta is recorded, so the return-risk story is
measurable rather than a claim.

HackTheFashion 2026 · Try-On Commerce · Laravel 12 + Inertia/React + Reverb +
Horizon + Clothsy AI.

![Board](docs/screenshots/board.jpg)

## Demo in one command

```bash
cp .env.example .env
composer install
npm install
docker compose up -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan storage:link
npm run build
```

Open <http://localhost:8000>.

| What | Value |
| --- | --- |
| Owner account | `demo@stylecircle.app` / `password` |
| Friend accounts | `tayo@stylecircle.app`, `zee@stylecircle.app` / `password` |
| Demo invite | <http://localhost:8000/c/DEMO2026SC> |
| Mock Clothsy | `CLOTHSY_MOCK=true` in `.env` (default) |

The seeded circle, **Date night in Lagos**, is fully rendered: look v1, votes,
comments, and a shared friend try-on. Nothing in the demo spends Clothsy
credits.

## What you can do

- **Try on** — photo + consent gate, normalized upload, Clothsy pre-upload, queued render.
- **Create a circle** — 3-step mobile-first flow (photo → garments → details), invite link.
- **Join** — guest or account, open or approval mode, presence and live board.
- **Vote and comment** — optimistic votes, live tallies, 1-per-2s comments with garment context.
- **Extract** — “Try on me”, per-user quota, private signed results, share to circle.
- **Remix** — append-only look versions, swaps/add/remove, restore, live look updates.
- **Close** — decision + confidence before/after, read-only board afterwards.
- **Ops** — retention purge, circle expiry, queue reconciliation, Horizon.

## Testing

```bash
docker compose exec app composer test     # Pest
docker compose exec app composer phpstan  # PHPStan level 9 + Larastan
docker compose exec app composer lint     # Pint, check only
```

Manual test checklist: [`docs/testing.md`](docs/testing.md)
Video script and submission copy: [`docs/demo-script.md`](docs/demo-script.md)
Design system: [`docs/ui.md`](docs/ui.md)
Action conventions: [`docs/actions.md`](docs/actions.md)

API docs are generated with Scramble at `/docs/api`.

## Clothsy modes

- **Mock (default)** — `CLOTHSY_MOCK=true` routes every call to a local fake
  that renders placeholder results in ~2 seconds. Development, tests, the
  seeded demo, and k6 never touch the provider.
- **Live** — set `CLOTHSY_KEY` and `CLOTHSY_MOCK=false`. The key is server-side
  only. Treat the 100-credit hackathon budget as scarce: caching, in-flight
  dedupe, per-user and per-circle extract quotas, and a circuit breaker are
  already in place.

## Architecture

The versioned REST API under `/api/v1` is the product; Inertia pages are a
first-party client of the same Actions and Resources. Business logic lives in
`app/Actions`, one class per use case, typed DTOs in and out.

See `Style Circle — Architectural Specification.md` for the full design and
[`docs/actions.md`](docs/actions.md) for the conventions.

```
app/Actions/      Auth, Profile, Garments, Groups, Vto, Extract
app/DTOs/         typed Action inputs/outputs
app/Events/       group envelope + private user events
app/Jobs/         thin queue wrappers
app/Services/     Clothsy client + fake, image normalizer
resources/js/     Inertia pages, design system, Echo
tests/Feature/    API, realtime, web; tests/Unit architecture rules
```

## Load checks

k6 scripts for the join storm and vote/comment path live in
[`tests/k6`](tests/k6/README.md). Run them against the **mock** stack only.

## Production image

```bash
docker compose -f compose.prod.yaml up -d --build
```

The `prod` Docker target installs no-dev Composer dependencies and builds Vite
assets at image build time. The compose file is prototype-grade (PHP's built-in
server, seeded demo, local disk storage) — put TLS and a real web server in
front for public traffic, and point `FILESYSTEM_*` at S3/R2.

## Known gaps

- The board doesn't render other members' shared extracts yet.
- Approval mode has API + UI for approving requests, but no notification email.
- Tallies are computed from `votes` per request; the Redis coalescing layer is
  deferred.
- Profile page spacing is still being polished.
