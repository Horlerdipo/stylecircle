# k6 load checks

These scripts exercise the **mock** stack (`CLOTHSY_MOCK=true`). Never point
them at live Clothsy: the hackathon key has 100 credits total.

Seed the demo circle first, then start k6 from the host (or a container with
network access to the app):

```bash
docker compose exec app php artisan db:seed --class=DemoSeeder --force

k6 run -e BASE_URL=http://localhost:8000 -e INVITE_CODE=DEMO2026SC \
       tests/k6/join-storm.js

k6 run -e BASE_URL=http://localhost:8000 -e INVITE_CODE=DEMO2026SC \
       -e GARMENT_ID=<garment-ulid> tests/k6/vote-comment.js
```

Find the garment id:

```bash
docker compose exec app php artisan tinker --execute='echo App\Models\Garment::first()->id;'
```

Watch queue depth and p95 during the run:

- Horizon: `/horizon` (set `HORIZON_ALLOWED_EMAILS` in `.env`)
- `docker compose exec redis redis-cli LLEN queues:vto`
- Laravel logs: `docker compose exec app php artisan pail`
