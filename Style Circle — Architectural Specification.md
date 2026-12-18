# Style Circle — Architectural Specification

HackTheFashion · Theme: reducing Return Risk with Virtual Try-On · Stack: Laravel, Reverb, React, Docker, Clothsy AI

## 1. Product Vision

Style Circle turns virtual try-on from a solo, private act into a shared decision. A shopper tries on a garment, packages the result as a **Style Group** (“Date night in Lagos”), shares a link, and friends vote and comment on each garment. The shopper buys only after social validation.

**Why this reduces returns.** Most fit-and-style returns come from a gap between how a garment looked online and how the buyer feels wearing it. VTO closes the visual gap. Friend feedback closes the confidence gap. Style Circle measures both through an `outcomes` record (confidence before and after, final decision), which gives you a concrete return-risk metric to show the judges.

**Core loop**

1. User A tries on garments (VTO) and creates a Style Group.
2. A shares the invite link.
3. Friends join (guest or account) and see A’s look on a live board.
4. Friends vote Yes/No per garment and comment.
5. A remixes the outfit from feedback; the board updates in real time.
6. Any friend can **Extract** a garment to see it on themselves.
7. A closes the circle with a decision (buy, skip, undecided).

## 2. Design Principles and Constraints

- **The VTO provider is the scarcest resource.** Everything else scales horizontally. Clothsy limits starts per account, so the whole design treats VTO as a rate-limited, cached, queued, priority-ordered service, and keeps it off the viral read path.
- **Laravel owns all business logic.** React never talks to Clothsy. The API key stays server-side.
- **Append-only looks.** A remix creates a new look version. History, undo and conflict handling come for free.
- **Server is the source of truth, WebSockets are the notification layer.** Every mutation goes through REST, is persisted, then broadcast. Clients can always rebuild state from a snapshot plus an event log.
- **Privacy by default.** A friend’s try-on result is private to that friend unless they choose to share it.

## 3. System Architecture

```mermaid
flowchart LR
  subgraph Client["React SPA"]
    UI["Group board UI"]
    ECHO["Laravel Echo client"]
    QC["Query cache + optimistic updates"]
  end
  subgraph Edge["Edge"]
    PX["Nginx / Traefik - TLS, routing"]
    CDN["CDN - images"]
  end
  subgraph Laravel["Laravel application"]
    API["REST API - Octane"]
    RV["Reverb WebSocket server"]
    HZ["Horizon workers - queues: broadcasts, vto, images, default"]
    SCH["Scheduler - pollers, cleanup"]
  end
  subgraph Data["Data"]
    PG[("PostgreSQL")]
    RD[("Redis - cache, queues, counters, pub/sub, locks")]
    OS[("Object storage - S3 / MinIO")]
  end
  CL["Clothsy AI API"]

  UI -->|"HTTPS JSON"| PX --> API
  ECHO <-->|"WSS"| PX --> RV
  UI -->|"images"| CDN --> OS
  API --> PG
  API --> RD
  API -->|"dispatch jobs, broadcast events"| RD
  RD --> HZ
  HZ --> PG
  HZ -->|"upload, create, poll"| CL
  HZ -->|"copy result image"| OS
  HZ -->|"broadcast"| RD
  RD <-->|"pub/sub fan-out"| RV
  SCH --> HZ
```

### Component responsibilities

| Component | Responsibility |
| --- | --- |
| React SPA | Group board, optimistic votes and comments, Echo subscriptions, profile photo capture, Extract UX |
| Laravel API | Auth (Sanctum), groups, garments, votes, comments, remix, VTO orchestration, policy and quotas |
| Reverb | Authenticated WebSocket fan-out for presence, votes, comments, remix and VTO status |
| Horizon workers | VTO start and poll jobs, image processing, broadcast jobs, notification jobs |
| Redis | Queues, rate-limit buckets, vote counters, VTO dedupe locks, Reverb scaling pub/sub, cache |
| PostgreSQL | Durable state of record |
| Object storage | User photos (private), garment images, VTO results copied from Clothsy |
| Clothsy AI | Generates the try-on image |

## 4. Clothsy Integration Contract

Based on Clothsy’s public developer docs. Re-check the details below against your dashboard before you code, since limits and fields can change.

| Item | Detail |
| --- | --- |
| Base URL | `https://api.clothsyai.fabricvton.com/api/v1` |
| Auth | `Authorization: Bearer clothsy_live_...` on every call, server-side only |
| Upload image | `POST /images`, multipart field `file`, JPEG or PNG up to 4 MB, free, returns `{id: "img_...", expiresAt}`; the id is valid 24 hours |
| Create try-on (async) | `POST /tryons`, JSON body, required `Idempotency-Key` header, returns `202 {id, status: "pending", pollUrl}` |
| Create try-on (sync) | `POST /tryons/sync`, holds up to about 45 s, returns 200 with the final state or 202 to poll. Docs advise polling for storefronts; use async |
| Get try-on | `GET /tryons/{id}`, poll every 2 to 3 s; `status` is `pending`, `success` or `failed` |
| Result | `resultUrl` is public, needs no key, and works for **24 hours** |
| Cost | 1 credit per finished try-on; failed try-ons are refunded |
| Rate limits | 12 try-on starts per minute per account; 30 uploads per minute |
| Input rules | One adult in the person photo. One garment per garment image. Image URLs must be HTTPS, return the image with 200 within 12 s, and **must not redirect** |
| Consent | Body field `consent: true` is required |
| AI label | Clothsy has an AI content label guide; show “AI-generated try-on” on every result |

**Create try-on request**

```json
POST /api/v1/tryons
Idempotency-Key: sc-9b1e...-1

{
  "personImageId": "img_eyJhIjoi...",
  "garmentImageUrl": "https://cdn.stylecircle.app/g/4f2a.jpg",
  "title": "Cropped denim jacket",
  "consent": true
}
```

**Responses**

```json
202 { "id": "7f3c2a9e-...", "status": "pending", "pollUrl": "/api/v1/tryons/7f3c2a9e-..." }

GET /tryons/{id}  ->  { "id": "...", "status": "success", "resultUrl": "https://api.clothsyai.fabricvton.com/i/eyJ..." }
GET /tryons/{id}  ->  { "id": "...", "status": "failed", "resultUrl": null, "message": "... Your credit has been returned." }
```

**Error codes you must handle**

| HTTP | Code | Style Circle behavior |
| --- | --- | --- |
| 400 | `INVALID_IMAGE_URL`, `IMAGE_DOWNLOAD_FAILED`, `UNSUPPORTED_IMAGE`, `INVALID_IMAGE_ID` | Fix input; re-upload the image if the id expired; serve garment images from your own CDN with no redirects |
| 401 | `INVALID_API_KEY` | Page the developer; open circuit breaker |
| 402 | `INSUFFICIENT_CREDITS` | Open circuit breaker; show “live try-ons paused”; serve cached results only |
| 403 | `CONSENT_REQUIRED` | Programming error; always send `consent: true` after capturing user consent |
| 413 | `IMAGE_TOO_LARGE` | Resize to about 1600 px on upload |
| 422 | `PERSON_PHOTO_REJECTED` | Ask the user for a clearer single-person, full-length photo |
| 422 | `GARMENT_REJECTED` | Set `garments.vto_supported = false`; hide Extract for it |
| 429 | `RATE_LIMITED` | Respect `Retry-After`; requeue |
| 500, 502, 503 | `INTERNAL_ERROR`, `START_FAILED`, `UNAVAILABLE` | Retry with the **same** idempotency key and exponential backoff |

**Idempotency rule.** The same key returns the earlier try-on without a second charge. Use one stable key per VTO attempt (`sc-{vto_session_id}-{attempt}`) and reuse it on retries. Use a new key only for a deliberate new attempt after a final failure.

**PHP client.** Clothsy ships a TypeScript SDK, so in Laravel write a thin `ClothsyClient` over the `Http` facade with `upload()`, `createTryOn()` and `getTryOn()`.

```php
final class ClothsyClient
{
    private function http(): PendingRequest
    {
        return Http::baseUrl(config('services.clothsy.base_url'))
            ->withToken(config('services.clothsy.key'))
            ->timeout(20)->acceptJson();
    }

    public function upload(string $absPath): array   // ['id' => 'img_...', 'expiresAt' => ...]
    {
        return $this->http()->attach('file', fopen($absPath, 'r'), basename($absPath))
            ->post('/images')->throw()->json();
    }

    public function createTryOn(array $body, string $idemKey): Response
    {
        return $this->http()->withHeaders(['Idempotency-Key' => $idemKey])
            ->post('/tryons', $body + ['consent' => true]);
    }

    public function getTryOn(string $id): Response
    {
        return $this->http()->get("/tryons/{$id}");
    }
}
```

**Multi-garment outfits.** Clothsy works best with one garment per call. For a two-piece outfit (top and bottom), the plan is to chain: try on the top, then use that result as the person image for the bottom. This costs one credit per garment and adds latency. Validate that a result image is accepted as a person input before you rely on it. If it is not, limit each look to one hero garment for the hackathon demo and show other pieces as tagged items.

## 5. Database Schema (PostgreSQL)

IDs are ULIDs unless noted. All tables have `created_at` and `updated_at`.

```mermaid
erDiagram
  USERS ||--o{ PROFILE_PHOTOS : has
  USERS ||--o{ GROUPS : owns
  GROUPS ||--o{ GROUP_MEMBERS : has
  USERS ||--o{ GROUP_MEMBERS : joins
  GROUPS ||--o{ LOOKS : contains
  LOOKS ||--o{ LOOK_GARMENTS : includes
  GARMENTS ||--o{ LOOK_GARMENTS : used_in
  GROUPS ||--o{ VOTES : receives
  GARMENTS ||--o{ VOTES : about
  USERS ||--o{ VOTES : casts
  GROUPS ||--o{ COMMENTS : has
  USERS ||--o{ COMMENTS : writes
  GROUPS ||--o{ VTO_SESSIONS : triggers
  USERS ||--o{ VTO_SESSIONS : requests
  GARMENTS ||--o{ VTO_SESSIONS : renders
  PROFILE_PHOTOS ||--o{ VTO_SESSIONS : source
  GROUPS ||--o{ GROUP_EVENTS : logs
  GROUPS ||--o| OUTCOMES : ends_with
```

### users

| Column | Type | Notes |
| --- | --- | --- |
| id | ulid PK |  |
| name | string | Display name |
| email | string null, unique | Null for guests |
| password | string null | Null for guests |
| is\_guest | bool | Guests can vote and comment. Extract needs a profile photo, so they upgrade on first Extract |
| avatar\_path | string null |  |
| adult\_confirmed\_at | timestamp null | Required before a photo is stored (Clothsy accepts adults only) |

### profile\_photos

| Column | Type | Notes |
| --- | --- | --- |
| id | ulid PK |  |
| user\_id | FK users |  |
| storage\_path | string | Private bucket, encrypted at rest |
| sha256 | char(64) | Used in VTO cache key |
| clothsy\_image\_id | string null | Cached `img_...` id |
| clothsy\_image\_expires\_at | timestamp null | Re-upload when expired |
| consent\_at | timestamp | Consent for AI try-on use |
| is\_active | bool | One active photo per user |
| deleted\_at | timestamp null | User-initiated delete; purge file |

### groups

| Column | Type | Notes |
| --- | --- | --- |
| id | ulid PK |  |
| owner\_id | FK users |  |
| title | string(120) |  |
| description | text null | “Date night in Lagos” |
| invite\_code | char(10) unique | Base62, rotatable |
| join\_mode | enum(open, approval) | Default open |
| status | enum(active, closed, expired) |  |
| current\_look\_id | FK looks null |  |
| event\_seq | bigint | Monotonic counter for sync |
| member\_cap | int | Default 200 |
| expires\_at | timestamp | Default 7 days |

### group\_members

| Column | Type | Notes |
| --- | --- | --- |
| group\_id, user\_id | composite PK |  |
| role | enum(owner, member) |  |
| status | enum(active, pending, removed) |  |
| joined\_at, last\_seen\_at | timestamp |  |

### garments

| Column | Type | Notes |
| --- | --- | --- |
| id | ulid PK |  |
| source | enum(catalog, url, upload) |  |
| merchant, product\_url | string null | Purchase link for the final decision |
| title | string(120) | Sent to Clothsy as `title` |
| category | enum(top, bottom, dress, outerwear, shoes, accessory) |  |
| price\_minor, currency | int, char(3) null |  |
| image\_path | string | Normalized JPEG or PNG, at most 4 MB, served from our CDN with no redirects |
| image\_sha256 | char(64) | Used in VTO cache key |
| vto\_supported | bool | Flipped to false on `GARMENT_REJECTED` |

### looks

An immutable outfit version inside a group.

| Column | Type | Notes |
| --- | --- | --- |
| id | ulid PK |  |
| group\_id | FK |  |
| version | int | Unique per group |
| parent\_look\_id | FK null | Remix lineage |
| created\_by | FK users |  |
| note | string null | “Swapped the jacket” |
| status | enum(rendering, ready, failed) |  |
| vto\_session\_id | FK null |  |
| result\_path | string null | Final composite image in our storage |

### look\_garments

| Column | Type | Notes |
| --- | --- | --- |
| look\_id, garment\_id | composite PK |  |
| slot | enum(top, bottom, dress, outerwear, shoes, accessory) |  |
| position | smallint | Render order |

### votes

| Column | Type | Notes |
| --- | --- | --- |
| id | bigserial PK |  |
| group\_id, garment\_id, user\_id | FK | Unique together, so a person’s opinion on a garment survives remixes |
| look\_id | FK | Look being viewed when cast |
| value | smallint | 1 = Yes, -1 = No |

### comments

| Column | Type | Notes |
| --- | --- | --- |
| id | ulid PK |  |
| group\_id | FK |  |
| garment\_id | FK null | Null means a comment on the whole look |
| look\_id | FK null |  |
| user\_id | FK |  |
| parent\_id | FK null | One level of replies |
| body | text(500) |  |
| deleted\_at | timestamp null | Soft delete |

### vto\_sessions

One row per try-on request, whether it is the owner’s look render, a remix render or an Extract.

| Column | Type | Notes |
| --- | --- | --- |
| id | ulid PK |  |
| kind | enum(look, extract) |  |
| requester\_id | FK users |  |
| group\_id | FK null |  |
| look\_id | FK null | Set for look renders |
| garment\_id | FK |  |
| profile\_photo\_id | FK |  |
| cache\_key | char(64) | sha256(photo\_sha + garment\_sha + title) |
| idempotency\_key | string unique | `sc-{id}-{attempt}` |
| clothsy\_tryon\_id | string null |  |
| status | enum(queued, uploading, processing, succeeded, failed, cancelled) |  |
| priority | smallint | look 10, extract 5 |
| attempts | smallint |  |
| error\_code, error\_message | string null | Clothsy code if any |
| result\_path | string null | Our copy of the image |
| result\_expires\_at | timestamp null | Our retention policy, not Clothsy’s 24 h |
| shared\_to\_group\_at | timestamp null | Set if requester shares the result |
| queued\_at, started\_at, completed\_at | timestamp |  |

Indexes: `(cache_key, status)`, `(status, priority, queued_at)`, `(requester_id, created_at)`.

### group\_events

Append-only log for reconnect catch-up and audit.

| Column | Type | Notes |
| --- | --- | --- |
| group\_id, seq | composite PK | `seq` from `groups.event_seq` incremented in the same transaction |
| type | string | Same names as the WebSocket events |
| payload | jsonb |  |
| created\_at | timestamp |  |

### outcomes

| Column | Type | Notes |
| --- | --- | --- |
| group\_id | PK FK |  |
| decision | enum(bought, skipped, undecided) |  |
| garment\_id | FK null | Item bought |
| confidence\_before, confidence\_after | smallint null | 1 to 5 self-reported |
| decided\_at | timestamp |  |

## 6. API Design

Base path `/api/v1`. Auth is Sanctum bearer tokens (guests get a token too). Errors share one shape: `{ "error": { "code": "...", "message": "...", "retry_after": 12 } }`. Mutating endpoints that spend credits require an `Idempotency-Key` header.

### Auth and profile

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `/auth/guest` | `{name}` returns user and token |
| POST | `/auth/register`, `/auth/login` | Full accounts; a guest token can be upgraded in place |
| POST | `/me/photos` | Multipart upload with `adult_confirmed` and `consent`; validates JPEG or PNG, resizes, stores, returns `photo_id` |
| GET, DELETE | `/me/photos`, `/me/photos/{id}` | List and delete (purges files) |

### Groups

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `/groups` | `{title, description, garment_ids[]}` creates the group and look v1, queues the render; returns `{id, invite_url, look: {id, status}}` with 201 |
| GET | `/groups/{id}` | Full snapshot: group, members, current look and garments, tallies, comments page, `last_seq` |
| POST | `/groups/join` | `{invite_code}` joins (or goes to `pending` if approval mode); throttled |
| GET | `/groups/{id}/events?after_seq=N` | Catch-up after reconnect |
| PATCH | `/groups/{id}` | Owner: title, description, join mode, expiry |
| POST | `/groups/{id}/invite/rotate` | Owner: new `invite_code` invalidates the old link |
| DELETE | `/groups/{id}/members/{user}` | Owner: remove member |
| POST | `/groups/{id}/close` | Owner: `{decision, garment_id?, confidence_after?}` writes `outcomes` |

### Garments

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/garments?q=&category=` | Catalog search |
| POST | `/garments` | Add by product URL or upload; server fetches, normalizes and hashes the image |

### Remix

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `/groups/{id}/looks` | Owner only. `{base_version, add: [], remove: [], swap: [{out, in}]}`. Returns 202 with the new look in `rendering`. Returns 409 `STALE_LOOK` if `base_version` is behind |
| POST | `/groups/{id}/looks/{look}/restore` | Make an earlier look current again (creates a new version) |

### Votes

| Method | Path | Purpose |
| --- | --- | --- |
| PUT | `/groups/{id}/garments/{garment}/vote` | `{value: 1 or -1}` idempotent upsert; changing a vote is the same call |
| DELETE | `/groups/{id}/garments/{garment}/vote` | Retract |
| GET | `/groups/{id}/tallies` | `{garment_id: {yes, no, mine}}` |

### Comments

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/groups/{id}/comments?garment_id=&after=` | Cursor pagination |
| POST | `/groups/{id}/comments` | `{garment_id?, parent_id?, body}` |
| DELETE | `/groups/{id}/comments/{comment}` | Author or owner |

### Extract and VTO sessions

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `/groups/{id}/garments/{garment}/extract` | Headers: `Idempotency-Key`. Body: `{source_look_id}`. Returns **200** with the session and `result_url` on a cache hit, or **202** with `{session_id, status: "queued", queue_position}` |
| GET | `/vto-sessions/{id}` | Fallback polling if the socket is down. Requester only |
| POST | `/vto-sessions/{id}/share` | Requester posts their result to the group board as a reaction card |

Extract-specific errors: `409 PROFILE_PHOTO_REQUIRED`, `422 GARMENT_NOT_TRYABLE`, `429 EXTRACT_QUOTA` (per user and per group), `503 VTO_PAUSED` (credits exhausted or circuit open).

## 7. Real-Time Event Map (Laravel Reverb)

**Channels**

| Channel | Type | Authorization | Use |
| --- | --- | --- | --- |
| `presence-group.{groupId}` | Presence | Active member of the group | Shared board events, who is online, typing whispers |
| `private-user.{userId}` | Private | Own user id | VTO results and quota messages that must not reach other members |

Events are broadcast with `ShouldBroadcast` on the `broadcasts` queue and carry `seq` (from `group_events`) so clients detect gaps and call `GET /groups/{id}/events?after_seq=N`.

| Event | Channel | Trigger | Key payload |
| --- | --- | --- | --- |
| `UserJoinedGroup` | group | Member activated | `user {id, name, avatar}`, `member_count` |
| `UserLeftGroup` | group | Removed or left | `user_id` |
| `JoinRequested` | private-user (owner) | Approval mode | `user`, `request_id` |
| `VoteCast` | group | PUT vote | `garment_id`, `user_id`, `value`, `tally {yes, no}` |
| `VoteRetracted` | group | DELETE vote | `garment_id`, `user_id`, `tally` |
| `TallyUpdated` | group | Debounced batch (see section 9) | `tallies {garment_id: {yes, no}}` |
| `CommentPosted` | group | POST comment | `comment`, `garment_id` |
| `CommentDeleted` | group | DELETE comment | `comment_id` |
| `GarmentRemixed` | group | New look created | `look {id, version, status: rendering}`, `added[]`, `removed[]`, `by` |
| `LookRendering` | group | Render started | `look_id`, `progress` |
| `LookReady` | group | VTO success for a look | `look_id`, `image_url` |
| `LookFailed` | group | VTO failure | `look_id`, `reason` |
| `LookRestored` | group | Restore endpoint | `look_id`, `version` |
| `GarmentExtracted` | group | Extract started, if the user allows it | `garment_id`, `user_id` (social proof counter only, no image) |
| `ExtractShared` | group | Requester shares result | `session_id`, `image_url`, `user_id` |
| `VtoSessionUpdated` | private-user | Every status change | `session_id`, `status`, `queue_position?` |
| `VtoSessionCompleted` | private-user | Success | `session_id`, `result_url`, `ai_label: true` |
| `VtoSessionFailed` | private-user | Final failure | `session_id`, `code`, `message`, `action` (reupload, retry, none) |
| `GroupClosed` | group | Owner closes | `decision`, `garment_id?` |
| `GroupUpdated` | group | PATCH or invite rotate | changed fields |

**Client-to-client whispers** (not persisted): `typing`, `cursor_on_garment`.

**Reconnect protocol:** on reconnect the client calls the snapshot or events endpoint with its last `seq`, applies missed events in order, then resumes the live stream. Never trust the socket as the only source of state.

## 8. The Extract Logic

**Goal:** User B taps **Extract** on a garment in A’s look and sees that garment on B’s own photo as fast as possible.

**Key point:** Extract sends the **original garment image** from the `garments` table to Clothsy, never A’s try-on result image. B’s photo is the person image.

```mermaid
sequenceDiagram
  autonumber
  participant B as React - User B
  participant API as Laravel API
  participant R as Redis
  participant W as VTO worker
  participant C as Clothsy API
  participant S as Object storage
  participant RV as Reverb

  B->>RV: subscribe private-user.B (already open)
  B->>API: POST /groups/G/garments/X/extract (Idempotency-Key)
  API->>API: auth, membership, photo and consent, quota checks
  API->>API: compute cache_key = sha256(photo + garment + title)
  alt cache hit
    API-->>B: 200 session with result_url
  else miss
    API->>R: SET NX lock on cache_key (dedupe in-flight)
    API->>API: insert vto_sessions (queued, priority 5)
    API->>R: dispatch StartVtoTryOn to vto queue
    API-->>B: 202 session_id, queue_position
    B->>B: show skeleton card
  end
  W->>R: take token from global 10 per minute bucket
  W->>C: POST /images (only if photo id missing or expired)
  C-->>W: img_id, expiresAt
  W->>C: POST /tryons (Idempotency-Key, personImageId, garmentImageUrl, title, consent)
  C-->>W: 202 tryon id, pending
  W->>RV: VtoSessionUpdated processing (via private-user.B)
  loop every 3 s until done or 5 min timeout
    W->>C: GET /tryons/id
    C-->>W: pending
  end
  C-->>W: success with resultUrl
  W->>S: download resultUrl, store original and thumbnail
  W->>API: mark succeeded, store result_path
  W->>RV: VtoSessionCompleted (private-user.B)
  RV-->>B: result_url
  B->>B: swap skeleton for image, show AI-generated label
```

### Step by step

1. **Trigger (React).** B taps Extract on garment X. The client generates a UUID `Idempotency-Key`, shows a skeleton card instantly, and confirms the `private-user.{B}` subscription is live. If B has no photo, the UI runs the upload and consent flow first and then retries the call.
2. **Validate (Laravel).** Check the Sanctum token, B’s active membership in group G, that X is in G’s current or earlier looks, that `garments.vto_supported` is true, that B has an active profile photo with `consent_at` set, and that B is within quota (for example 5 Extracts per hour and 20 per group).
3. **Cache lookup.** Compute `cache_key`. If a `succeeded` session with the same key and an unexpired `result_path` exists, return 200 at once with a signed image URL. A repeat Extract by the same person costs nothing.
4. **De-duplicate in flight.** Take a Redis `SET NX` lock on `cache_key`. If another request holds it, attach to the existing session instead of creating a second render.
5. **Enqueue.** Insert `vto_sessions` (`queued`, priority 5, `idempotency_key = sc-{id}-1`), dispatch `StartVtoTryOn` on the `vto` queue, return 202 with the queue position.
6. **Rate-limited start (worker).** The job takes a token from a global Redis bucket set to 10 starts per minute, leaving headroom under Clothsy’s 12. It orders by priority, then age. No token means release the job with a delay.
7. **Prepare images.** If `clothsy_image_id` is missing or expired, call `POST /images` with B’s stored photo and cache the id. Pass the garment as `garmentImageUrl` from your CDN (HTTPS, direct 200, no redirect, 4 MB or less), or upload it the same way.
8. **Start.** `POST /tryons` with `personImageId`, the garment image, `title` (from `garments.title`) and `consent: true`. Store `clothsy_tryon_id`, set status `processing`, broadcast `VtoSessionUpdated`.
9. **Poll.** Schedule `PollVtoTryOn` every 2 to 3 seconds. Prefer one batched poller that checks all in-flight sessions under a global polling budget, so 100 concurrent Extracts do not become 100 timers. Timeout after 5 minutes and mark failed.
10. **Finish.** On `success`, download `resultUrl` immediately (it expires in 24 hours), store the full image and a thumbnail in object storage, set `succeeded`, release the lock, broadcast `VtoSessionCompleted` on `private-user.{B}`. On `failed`, record the message (Clothsy refunds the credit), broadcast `VtoSessionFailed` with an `action` hint.
11. **Deliver (React).** Replace the skeleton with the image, show the “AI-generated try-on” label, and offer **Share to group** and **Add to my cart**. If the socket dropped, the client falls back to `GET /vto-sessions/{id}`.
12. **Optional social proof.** If B opted in, broadcast `GarmentExtracted` so A sees “3 friends tried this on”. If B shares, `ExtractShared` posts the image to the board.

### Failure handling

| Failure | Behavior |
| --- | --- |
| `PERSON_PHOTO_REJECTED` | `VtoSessionFailed` with `action: reupload`; UI explains one adult, full length, facing camera |
| `GARMENT_REJECTED` | Mark garment unsupported; hide Extract for it |
| `RATE_LIMITED` | Release job after `Retry-After`; the user sees a longer queue position, not an error |
| 5xx, `START_FAILED`, `UNAVAILABLE` | Retry up to 3 times with the same idempotency key and backoff |
| `INSUFFICIENT_CREDITS` | Open circuit breaker, cancel queued sessions with `VTO_PAUSED`, serve cached results only |
| Worker crash mid-flight | Session stays `processing`; the reconciler (every minute) resumes polling by `clothsy_tryon_id` |

## 9. Remix Flow

1. Owner sends `POST /groups/{id}/looks` with `base_version`.
2. Server locks the group row, checks `base_version == current version` (otherwise `409 STALE_LOOK`), inserts look v+1 with its `look_garments`, sets `status = rendering`, and appends `GarmentRemixed` to `group_events`.
3. All clients receive `GarmentRemixed` and instantly update the garment cards and show a shimmer on the look image. Votes and comments remain attached to each garment, so garments that stay in the outfit keep their tally.
4. A `StartVtoTryOn` job runs at priority 10 (ahead of Extracts). Success triggers `LookReady` and the image swaps in.
5. Restoring an older look creates a new version pointing at the old garments, so the log stays linear. Reuse the VTO cache so restoring a look already rendered costs nothing.

## 10. Scalability for a Viral Share

**What goes viral is reading, not rendering.** Thousands of people open one link, but only a few trigger try-on. Protect the VTO path and make everything else cheap.

**Read path**

- Cache the group snapshot in Redis with a short TTL and ETag; invalidate on write.
- Serve all garment and result images from a CDN with long cache headers and signed URLs for private ones.
- Guest join is a single indexed insert; no email or photo is needed to vote or comment.
- Join the link flow through `GET /groups/join` throttling by IP and code to stop guessing and floods.

**WebSocket tier**

- Run Reverb with Redis scaling enabled so multiple Reverb containers share a pub/sub bus. Put them behind the proxy with a WSS upgrade; raise file descriptor limits.
- Use presence channels for groups up to about 100 members. Above that, switch to a plain private channel plus an aggregated `online_count`, because presence member lists grow with every join.
- Set `member_cap` on groups and show “circle full” with a read-only spectator mode beyond it.

**Write path (votes and comments)**

- Votes are an upsert on `(group_id, garment_id, user_id)`. Update a Redis hash of counters atomically, return the new tally, and persist asynchronously through a batched job.
- Do not broadcast every vote at high volume. Broadcast `VoteCast` normally, but when a group exceeds a threshold (for example 20 votes per second), switch to coalesced `TallyUpdated` every 300 to 500 ms.
- Comments are rate-limited per user (for example 1 per 2 s) and capped at 500 characters.

**VTO admission control (the real bottleneck)**

At 12 starts per minute, the account cannot render more than about 720 try-ons an hour. Design for that ceiling:

- A global Redis token bucket at 10 per minute with priority ordering: owner look, remix, then Extract.
- Cache by `cache_key` so identical requests are free, and de-duplicate in flight.
- Per-user and per-group Extract quotas; show queue position and an estimated wait.
- Lazy rendering: an Extract button is available on every garment, but nothing renders until it is tapped.
- Degrade gracefully: when the queue exceeds a limit or credits run out, switch Extract to “notify me when ready” or show a pre-rendered sample, never an error page.
- For production, request a higher limit from Clothsy.

**Application and data**

- Laravel Octane (RoadRunner or Swoole) for the API; stateless containers scale horizontally.
- Separate queues and Horizon supervisors for `broadcasts`, `vto`, `images` and `default`, so a VTO backlog never delays chat.
- PostgreSQL with the indexes above, PgBouncer for connection pooling, and a read replica for snapshot reads if needed.
- `group_events` gives cheap reconnect recovery, so a Reverb node restart does not corrupt state.
- Load test with k6: a 5,000 virtual-user join storm plus a WebSocket vote and comment scenario, while watching queue depth and p95 latency.

## 11. Docker and Deployment

| Service | Image and role | Scale |
| --- | --- | --- |
| `proxy` | Nginx or Traefik: TLS, routes `/api` to app, `/app` to Reverb, static React | 1 or more |
| `web` | Laravel app on Octane | N |
| `reverb` | `php artisan reverb:start` | N, with Redis scaling |
| `horizon` | `php artisan horizon` | N |
| `scheduler` | `schedule:work` (pollers, reconciler, cleanup) | 1 |
| `postgres` | PostgreSQL 16 | 1 |
| `redis` | Redis 7 | 1 |
| `minio` | S3-compatible storage (use real S3 or R2 in production) | 1 |
| `frontend` | Multi-stage build of the React app, served by the proxy | built at deploy |

- One multi-stage PHP Dockerfile (composer install, then slim runtime) reused by `web`, `reverb`, `horizon` and `scheduler` with different commands.
- Healthchecks on every service. `depends_on` with `condition: service_healthy`.
- Secrets via environment: `CLOTHSY_API_KEY`, `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_SCALING_ENABLED=true`, `DB_*`, `REDIS_*`, `AWS_*`.
- React connects with Laravel Echo (`broadcaster: 'reverb'`), sending the Sanctum bearer token to `/broadcasting/auth`.

## 12. Security, Privacy and Compliance

- **Adults only.** Clothsy accepts one adult per person photo. Capture an adult confirmation and consent before storing any photo, and reject group photos.
- **Photo privacy.** Photos live in a private bucket with signed, short-lived URLs. Friends never see B’s photo, and B’s Extract result is private to B unless shared.
- **Delete means delete.** `DELETE /me/photos/{id}` purges the file, the cached Clothsy image id and derived results.
- **AI label.** Show “AI-generated try-on” on every VTO image, as Clothsy’s guide asks.
- **Retention.** Copy results out of Clothsy within 24 hours (they expire), and apply your own retention (for example 30 days) afterward.
- **Link safety.** 10-character random invite codes, rotatable, throttled, with optional owner approval and expiry.
- **Abuse.** Rate limits, report and block on comments, owner can remove members.
- **Key handling.** The Clothsy key exists only in server environment variables and never reaches the browser.

## 13. Hackathon Build Order

1. Auth (guest and account), profile photo upload with consent.
2. `ClothsyClient`, `vto_sessions`, the `vto` queue with the token bucket, and one end-to-end try-on for the owner’s look.
3. Groups, invite link, join, snapshot endpoint.
4. Reverb channels, votes with tallies, comments.
5. Extract (cache, dedupe, private result delivery).
6. Remix (versioned looks, optimistic board update).
7. Outcome capture and a simple dashboard of confidence before and after.
8. Docker Compose, a demo seed, a k6 script for the scalability story.

**Cut if time is short:** multi-garment chaining (use one hero garment per look), approval mode, restore, share-to-group.

**Things to verify early with Clothsy’s docs:** the polling rate limit, whether a result image is accepted as a person input for chained try-ons, and your credit balance (every finished try-on costs a credit, so budget your demo).

## 14. Hackathon Alignment (from the Devpost page)

**Facts that change the design**

| Devpost fact | Consequence for Style Circle |
| --- | --- |
| **100 try-ons per team** (API key emailed within 96 hours of the request form) | The real ceiling is 100 renders total, not 720 per hour. Treat credits as a budget: aggressive caching, per-user Extract quota of 2 to 3, a hard global credit floor that switches to saved results, and no load-testing against live Clothsy (use a mock server) |
| **Only judging criterion listed: try-on latency and accuracy** | Optimize the time to first image. Upload the user’s photo to Clothsy when it is saved (not at Extract time), poll every 2 seconds, show queue and progress state, and prefer the garment as a clean single-item product photo |
| Must be a working web or mobile prototype, more than a thin wrapper | The social layer (groups, live votes, Remix, Extract) is the differentiator; keep it demo-able end to end |
| No minors, consent required, no deceptive content | Keep the adult confirmation and consent gate before any photo is stored; no group or child photos |
| Key must never be in browser code or a public repo | Already the design: server-only env var, `.env` excluded from git |
| Submission needs repo with setup steps, text description, screenshots, 1 to 3 minute public video, testing access link | Docker Compose with a seeded demo and a one-command start is a strength. Provide a demo login and pre-seeded group so judges can test without spending credits |
| Deadline **Dec 31, 2026, 5:00 pm EST** (Jan 1, 3:30 am IST) | Plan roughly 13 days from today; see the cut list below |
| Eligibility lists **students only**, no companies | Confirm you qualify under the full rules page before investing more time |

**Track.** Choose **Try-On Commerce** and state in the description how social validation lowers return risk (the `outcomes` table gives you before and after confidence as evidence).

**Credit budget for the demo (100 total)**

| Use | Credits |
| --- | --- |
| Development and debugging | 40 |
| Seeded demo group (owner look plus 2 remixes) | 10 |
| Seeded Extract results for 3 demo friends | 10 |
| Live Extract during the recorded demo and judge access | 20 |
| Reserve | 20 |

Because results are copied into your own storage, seeded demo content costs nothing after the first render. Judges who try live Extract hit the per-user quota and then see saved examples.

**Revised minimum build for the deadline**

1. Guest and account auth, photo consent, one-adult photo guidance.
2. Group creation with invite link and join.
3. One-garment look render (async create, poll, copy result).
4. Reverb: votes, comments, presence, `LookReady`.
5. Extract with cache, dedupe and quota.
6. Remix as a single swap, with versioning.
7. Docker Compose, seed data, README, mock Clothsy mode (`CLOTHSY_MOCK=1`) for development without spending credits.

Defer: chained multi-garment outfits, approval mode, restore, share-to-group, coalesced tallies, presence fallback for large groups.

## 15. Revision: API-First Full-Stack App (Laravel + Inertia + React)

This section supersedes the earlier assumption of a separate React SPA. Style Circle is now one Laravel application with two clients on top of the same API: the Inertia + React web app, and any future mobile app or third party.

**Principle.** The versioned REST API (`/api/v1`, section 6) is the product. Inertia pages are a thin first-party web client of that same logic, never a second implementation of it.

### Layering

```mermaid
flowchart TB
  subgraph Clients["Clients"]
    WEB["Inertia + React web app"]
    MOB["Future mobile app"]
    EXT["Third-party integrations"]
  end
  subgraph Laravel["Laravel application"]
    PAGES["Inertia page controllers - web routes"]
    API["API controllers - api/v1 routes"]
    ACT["Actions and services - all business logic"]
    RES["API Resources - shared response shapes"]
    POL["Policies, form requests, rate limits"]
    EV["Events and Reverb broadcasting"]
  end
  DB[("PostgreSQL, Redis, object storage")]
  CL["Clothsy AI"]

  WEB -->|"page visits"| PAGES
  WEB -->|"fetch for live mutations"| API
  MOB -->|"bearer token"| API
  EXT -->|"bearer token"| API
  PAGES --> ACT
  API --> ACT
  PAGES --> RES
  API --> RES
  ACT --> POL
  ACT --> EV
  ACT --> DB
  ACT --> CL
```

**Rules that keep it API-first**

1. **No logic in controllers.** Both page controllers and API controllers call the same Action classes (`CreateGroup`, `CastVote`, `RemixLook`, `ExtractGarment`, `StartVtoSession`).
2. **One response shape.** Inertia props are built from the same API Resource classes as the JSON responses (`GroupResource`, `LookResource`, `TallyResource`), so web and mobile always see the same data.
3. **Mutations go through the API.** React calls `/api/v1/...` for votes, comments, Remix and Extract. Inertia page visits are for navigation and first load only.
4. **Same authorization everywhere.** Policies and form requests are shared, and a test suite exercises the API directly; page tests only assert props.
5. **Documented contract.** Generate OpenAPI docs from the routes (for example with Scramble or Scribe) and publish them with the repo.

### Authentication

| Client | Mechanism |
| --- | --- |
| Inertia web app (first party, same domain) | Sanctum stateful session cookies with CSRF. Guests are real session users created by `POST /auth/guest` |
| Mobile app, integrations | Sanctum personal access tokens (`Authorization: Bearer ...`) |
| Reverb channel auth | `/broadcasting/auth` behind the `auth:sanctum` guard, so cookie and token clients both work |

This replaces the bearer-only assumption in sections 6 and 11. Token issuance endpoints (`/auth/login`, `/auth/guest` with `device_name`) stay in the API for mobile.

### Web routes and Inertia pages

| Route | Page component | Props (from API Resources) |
| --- | --- | --- |
| `/` | `Landing` | Featured demo group |
| `/c/{invite_code}` | `Join` | Group preview, member count, join mode |
| `/groups/{id}` | `Board` | Snapshot: group, members, current look, garments, tallies, comments, `last_seq` |
| `/groups/new` | `CreateGroup` | Garment catalog, user photos |
| `/me/photos` | `Photos` | Photos, consent state |
| `/vto/{id}` | `TryOnResult` | VTO session (requester only) |
| `/groups/{id}/outcome` | `Outcome` | Close-out form, confidence before and after |

The `Board` page holds the live state: initial props seed local state, Echo events patch it, and a partial reload (`only: ['group', 'tallies']`) plus `GET /groups/{id}/events?after_seq=N` repair any gap.

### Project structure

```text
app/
  Actions/            # CastVote, RemixLook, ExtractGarment, StartVtoSession ...
  Http/
    Controllers/Api/V1/    # JSON controllers
    Controllers/Web/       # Inertia controllers (call Actions, return Inertia::render)
    Resources/             # shared API Resources
    Requests/              # shared form requests
  Models/  Policies/  Events/  Jobs/  Services/Clothsy/
resources/js/
  Pages/              # Board.jsx, Join.jsx, CreateGroup.jsx ...
  Components/         # GarmentCard, VoteBar, CommentThread, ExtractButton ...
  lib/api.js          # axios client for /api/v1 (cookie + CSRF)
  lib/echo.js         # Laravel Echo (Reverb)
routes/ web.php  api.php  channels.php
tests/ Feature/Api/   # primary suite
```

### Impact on earlier sections

- **Section 3 (architecture):** The React SPA and Laravel are one deployable app. Vite builds the assets into the same image, and Laravel serves the pages.
- **Section 6 (API):** Unchanged and now authoritative. Read endpoints such as `GET /groups/{id}` still exist for mobile; web reads use page props that wrap the same resources.
- **Section 11 (Docker):** Remove the separate `frontend` service. The `web` image runs `npm run build` in a build stage. Add a `vite` dev service only for local development.
- **Section 13 and 14 (build order):** Step 1 becomes scaffold Laravel with the React Inertia starter kit, add Sanctum for tokens, and write the Actions layer before any page.
- **Everything else** (schema, Clothsy integration, Extract flow, Remix, event map, scalability, credit budget) is unchanged.
