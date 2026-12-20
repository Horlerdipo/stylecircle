import http from 'k6/http';
import { check, sleep } from 'k6';

// Vote + comment path: each VU joins as a guest, votes on the hero garment,
// comments, and retracts. Mock stack only.
//
//   k6 run -e BASE_URL=http://localhost:8000 -e INVITE_CODE=DEMO2026SC \
//          -e GARMENT_ID=<ulid> tests/k6/vote-comment.js

export const options = {
    vus: Number(__ENV.VUS || 10),
    duration: __ENV.DURATION || '30s',
    thresholds: {
        http_req_failed: ['rate<0.05'],
    },
};

const BASE = __ENV.BASE_URL || 'http://localhost:8000';
const INVITE = __ENV.INVITE_CODE || 'DEMO2026SC';
const GARMENT = __ENV.GARMENT_ID;

const json = { 'Content-Type': 'application/json', Accept: 'application/json' };

export default function () {
    const guest = http.post(
        `${BASE}/api/v1/auth/guest`,
        JSON.stringify({ name: `voter-${__VU}-${__ITER}` }),
        { headers: json },
    );

    if (guest.status !== 201) {
        sleep(1);
        return;
    }

    const token = guest.json('token');
    const auth = { ...json, Authorization: `Bearer ${token}` };

    const join = http.post(
        `${BASE}/api/v1/groups/join`,
        JSON.stringify({ invite_code: INVITE }),
        { headers: auth },
    );

    check(join, { 'joined': (response) => [200, 202].includes(response.status) });

    if (join.status >= 400 || !GARMENT) {
        sleep(1);
        return;
    }

    const groupId = join.json('data.group.id');
    const vote = http.put(
        `${BASE}/api/v1/groups/${groupId}/garments/${GARMENT}/vote`,
        JSON.stringify({ value: __ITER % 2 === 0 ? 1 : -1 }),
        { headers: auth },
    );

    check(vote, { 'vote saved': (response) => response.status === 200 });

    const comment = http.post(
        `${BASE}/api/v1/groups/${groupId}/comments`,
        JSON.stringify({ body: `fit check ${__VU}-${__ITER}`, garment_id: GARMENT }),
        { headers: auth },
    );

    check(comment, { 'comment posted or throttled': (response) => [201, 429].includes(response.status) });

    http.del(`${BASE}/api/v1/groups/${groupId}/garments/${GARMENT}/vote`, null, { headers: auth });

    sleep(3);
}
