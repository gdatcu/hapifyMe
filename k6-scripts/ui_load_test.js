import http from 'k6/http';
import { sleep, check } from 'k6';

export const options = {
  stages: [
    { duration: '1m', target: 10 }, // Ramp up to 10 users over 1 minute
    { duration: '1m', target: 10 }, // Stay at 10 users for 1 minute
    { duration: '30s', target: 0 },  // Ramp down to 0 users over 30 seconds
  ],
};

export default function () {
  // Ensure the URL is correct and accessible
  const res = http.get('https://apps.qualiadept.eu/hapifyme');
  
  // Check if the response status is 200
  check(res, {
    'is status 200': (r) => r.status === 200,
    'body size is greater than 0': (r) => r.body.length > 0,
  });
  
  // Simulate user "think time"
  sleep(1);
}
