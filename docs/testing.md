# Manual test checklist

Start clean:

```bash
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan storage:link
npm run build
```

Open <http://localhost:8000>. Demo owner: `demo@stylecircle.app` / `password`.
Invite: `/c/DEMO2026SC`.

## Core loop (two windows)

1. Log in as the demo owner → dashboard shows *Date night in Lagos* with a
   rendered look.
2. Open the board → AI label, verdict meter, votes, comments, members.
3. Copy the invite link → open in incognito → guest name → join.
4. Vote Yes in incognito → the owner window tally updates without reload.
5. Change to No, retract, comment → both update live; second comment within
   2 seconds returns the friendly rate-limit message.
6. Click **Try on me** on a garment → skeleton, then a private result in
   “Your try-ons”. Share it.
7. Owner → **Remix** → add/remove a garment → board flips to *Styling…* then
   the next version. Open Remix again → history shows versions and **Restore**.
8. Owner → **Close** → choose Bought/Skipped, set confidence → board becomes
   read-only with the outcome banner.
9. Disconnect test: `docker compose restart reverb` → the board reconnects and
   repairs missed events (`last event #` keeps climbing).

## Edge cases

- Create a new circle without a photo → inline photo step comes first.
- Select two garments from the same category → API returns `DUPLICATE_SLOT`.
- Join with a bad code → invite page shows the not-found state.
- Set a group to approval mode (`PATCH /api/v1/groups/{id}` with
  `join_mode=approval`), join from incognito → pending; owner board shows
  **Join requests** with Approve/Reject.
- Run `docker compose exec app php artisan groups:expire` with an old group →
  status `expired`; `vto:purge-results` removes expired images.
- Hit a protected URL as an outsider → branded 403.

## API smoke (owner token)

```bash
TOKEN=$(docker compose exec -T app php artisan tinker --execute='echo App\Models\User::where("email","demo@stylecircle.app")->first()->createToken("manual")->plainTextToken;' | tail -1)
GROUP=$(docker compose exec -T app php artisan tinker --execute='echo App\Models\Group::where("invite_code","DEMO2026SC")->first()->id;' | tail -1)
GARMENT=$(docker compose exec -T app php artisan tinker --execute='echo App\Models\Garment::first()->id;' | tail -1)

curl -s "http://localhost:8000/api/v1/groups/$GROUP" -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'
curl -s -X PUT "http://localhost:8000/api/v1/groups/$GROUP/garments/$GARMENT/vote" \
  -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"value":1}'
curl -s -X POST "http://localhost:8000/api/v1/groups/$GROUP/garments/$GARMENT/extract" \
  -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -H "Idempotency-Key: $(uuidgen)" -d '{}'
```

Expected: snapshot 200 with `look`, `tallies`, `outcome`; vote 200 with
`data.tally`; extract 200/202 with a session id.

## Quality gates

```bash
docker compose exec app composer test
docker compose exec app composer phpstan
docker compose exec app composer lint
```
