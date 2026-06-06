import http from 'k6/http';
import { check, sleep } from 'k6';

export let options = {
    stages: [
        { duration: '10m', target: 50 }, // Ramp up to 50 users and stay for 10 minutes
        { duration: '5m', target: 0 },    // Ramp down to 0
    ],
};

export default function () {
    const url = 'https://apps.qualiadept.eu/hapifyme';
    const response = http.get(url);

    check(response, {
        'status is 200': (r) => r.status === 200,
        'body size is greater than 0': (r) => r.body.length > 0,
    });

    sleep(1);
}
