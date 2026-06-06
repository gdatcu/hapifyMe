import http from 'k6/http';
import { check, sleep } from 'k6';

// Utility function to generate random strings
function generateRandomString(length) {
    const characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    let result = '';
    for (let i = 0; i < length; i++) {
        result += characters.charAt(Math.floor(Math.random() * characters.length));
    }
    return result;
}

export let options = {
    vus: 20, // 20 virtual users
    duration: '1m', // Run the test for 1 minute
};

export default function () {
    const url = 'https://apps.qualiadept.eu/hapifyme/api/user/register.php';

    // Generate random values for first name, last name, and email
    const firstName = `TestUser_${generateRandomString(5)}`;
    const lastName = `LastName_${generateRandomString(5)}`;
    const email = `user_${generateRandomString(8)}@example.com`;

    // Payload formatted as x-www-form-urlencoded
    const payload = `first_name=${firstName}&last_name=${lastName}&email=${email}&password=qazXSW@13`;

    // Set Content-Type to application/x-www-form-urlencoded
    const params = {
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'accept': 'application/json', // Optional, based on your API requirement
        },
    };

    let response = http.post(url, payload, params);

    // Log the generated data
    console.log(`Generated first name: ${firstName}`);
    console.log(`Generated last name: ${lastName}`);
    console.log(`Generated email: ${email}`);

    // Log the response status and response time
    console.log(`Response status: ${response.status}`);
    console.log(`Response time: ${response.timings.duration} ms`);

    // Log the full response body (optional, for debugging purposes)
    console.log(`Response body: ${response.body}`);

    // Perform checks on the response
    check(response, {
        'is status 201': (r) => r.status === 201,
        'response time is acceptable': (r) => r.timings.duration < 200,
        'response contains success': (r) => JSON.parse(r.body).status === 'success',
    });

    sleep(1);
}
