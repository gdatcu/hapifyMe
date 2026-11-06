import http from 'k6/http';
import { check, sleep } from 'k6';

export let options = {
    stages: [
        { duration: '10m', target: 50 }, // Maintain 50 users for 10 minutes
        { duration: '5m', target: 0 },    // Ramp down to 0
    ],
};

export default function () {
    const url = 'https://apps.qualiadept.eu/hapifyme';
    const response = http.get(url);

    check(response, {
        'status is 200': (r) => r.status === 200,
    });

    sleep(1);
}