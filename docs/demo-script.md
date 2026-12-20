# Demo script (1–2 minutes)

Record on a phone-width window to prove mobile-first. Seed the demo circle
first so no credits are spent.

## Beats

| Time | On screen | Say |
| --- | --- | --- |
| 0:00 | Landing | “Online shopping has a confidence problem. We fixed the group part.” |
| 0:08 | Create → photo → garments → details | “One photo, one piece, one circle.” |
| 0:20 | Board | “The look renders, friends get a private link, and the board is live.” |
| 0:30 | Incognito invite → guest name → join | “No account needed to have an opinion.” |
| 0:38 | Two windows: vote yes, comment | “Votes and comments land instantly. Votes stay attached to the garment, even after a remix.” |
| 0:50 | Extract “Try on me” | “Every friend can see the piece on themselves. Private by default, shareable by choice.” |
| 1:02 | Remix → add trousers → v2 | “The owner remixes the outfit. History is append-only, so restoring is one tap.” |
| 1:15 | Close circle → bought + confidence | “Closing records the decision and the confidence delta — our return-risk metric.” |
| 1:25 | Dashboard | “Fewer ‘I’ll return it later’ moments. More pieces that feel like you.” |

## Devpost copy

**Short description**
Style Circle is a social fitting room: try on a garment with AI, invite friends
to vote and comment on a live board, remix the look together, then buy only the
pieces the circle loves.

**Problem**
Fit and style uncertainty drives returns, and shopping alone gives no feedback
loop. Virtual try-on shows the garment; it doesn't tell you whether to buy it.

**Solution**
- Clothsy AI try-on on the shopper's own photo.
- A private Style Group with a live board, votes, comments, presence.
- Extract: friends see the garment on themselves.
- Remix: versioned outfit changes with history.
- Outcomes: buy/skip + confidence before/after as the return-risk metric.

**Tech**
Laravel 12 API-first (Actions + DTOs), Inertia/React, Reverb presence channels,
Horizon queues, Redis, PostgreSQL, Docker, Clothsy AI (mock mode for judges).

**What we're proud of**
The VTO provider is treated as scarce: cache keys, in-flight dedupe, priority
queues, quotas, circuit breaker, and a seeded demo that costs zero credits.
