import http from 'k6/http';
import { check, sleep } from 'k6';

// Join storm: many guests open the same invite link and join.
// Run against the mock stack, never against live Clothsy.
//
//   docker compose exec app php artisan db:seed --class=DemoSeeder --force
//   k6 run -e BASE_URL=http://localhost:8000 -e INVITE_CODE=DEMO2026SC tests/k6/join-storm.js

export const options = {
    vus: Number(__ENV.VUS || 20),
    duration: __ENV.DURATION || '30s',
    thresholds: {
        http_req_failed: ['rate<0.05'],
        http_req_duration: ['p(95)<800'],
    },
};

const BASE = __ENV.BASE_URL || 'http://localhost:8000';
const INVITE = __ENV.INVITE_CODE || 'DEMO2026SC';

const json = { 'Content-Type': 'application/json', Accept: 'application/json' };

export default function () {
    const guest = http.post(
        `${BASE}/api/v1/auth/guest`,
        JSON.stringify({ name: `vu-${__VU}-${__ITER}` }),
        { headers: json },
    );

    const joined = check(guest, {
        'guest created': (response) => response.status === 201 && !!response.json('token'),
    });

    if (!joined) {
        sleep(1);
        return;
    }

    const token = guest.json('token');
    const join = http.post(
        `${BASE}/api/v1/groups/join`,
        JSON.stringify({ invite_code: INVITE }),
        { headers: { ...json, Authorization: `Bearer ${token}` } },
    );

    check(join, {
        'joined circle': (response) => [200, 202].includes(response.status),
    });

    sleep(1);
}
