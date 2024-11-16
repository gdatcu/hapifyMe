import http from 'k6/http';
import { check, sleep } from 'k6';

export let options = {
    stages: [
        { duration: '30s', target: 10 }, // Ramp up to 10 users
        { duration: '10s', target: 100 }, // Spike to 100 users
        { duration: '30s', target: 10 }, // Ramp down to 10 users
        { duration: '1m', target: 0 },    // Ramp down to 0
    ],
};

export default function () {
    const url = 'https://test.hapifyme.com';
    const response = http.get(url);

    check(response, {
        'status is 200': (r) => r.status === 200,
        'body size is greater than 0': (r) => r.body.length > 0,
    });

    sleep(1);
}