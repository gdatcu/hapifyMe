describe('Performance Testing for hapifyMe', () => {
    beforeEach(() => {
        // This will run before each test
        cy.visit('/');
    });

    // Utility function to generate random strings
function generateRandomString(length) {
    const characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    let result = '';
    for (let i = 0; i < length; i++) {
        result += characters.charAt(Math.floor(Math.random() * characters.length));
    }
    return result;
}

    it('should load the homepage quickly', () => {
        const startTime = performance.now();
        
        cy.visit('/', {
            onBeforeLoad: (win) => {
                win.performance.mark('start');
            },
        });

        cy.window().then((win) => {
            win.performance.mark('end');
            win.performance.measure('HomePageLoad', 'start', 'end');

            const measures = win.performance.getEntriesByName('HomePageLoad');
            const loadDuration = measures[0].duration;

            cy.log(`Homepage load duration: ${loadDuration} ms`);
            expect(loadDuration).to.be.lessThan(2000); // Adjust threshold as needed
        });
    });

    it('should respond quickly to API endpoints', () => {
        const endpoints = [
            {
                url: '/api/user/register.php',
                method: 'POST',
                body: () => {
                    // Generate random data for each test
                    const firstName = `TestUser_${generateRandomString(5)}`;
                    const lastName = `LastName_${generateRandomString(5)}`;
                    const email = `user_${generateRandomString(8)}@example.com`;
                    return `first_name=${firstName}&last_name=${lastName}&email=${email}&password=qazXSW@13`;
                },
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'accept': 'application/json',
                },
                expectedStatus: 201, // Expected response code for this endpoint
            },
            {
                url: '/api/user/login.php',
                method: 'POST',
                body: JSON.stringify({
                    username: 'george-cristian_datcu_2',
                    password: 'qazXSW@13',
                }),
                headers: {
                    'Content-Type': 'application/json',
                    'accept': 'application/json',
                },
                expectedStatus: 200, // Expected response code for this endpoint
            },
        ];
    
        endpoints.forEach((endpoint) => {
            cy.request({
                method: endpoint.method,
                url: endpoint.url,
                body: typeof endpoint.body === 'function' ? endpoint.body() : endpoint.body || null,
                headers: endpoint.headers || {},
                failOnStatusCode: false, // Prevent test from failing on non-2xx/3xx status codes
            }).then((response) => {
                const duration = response.duration;
                cy.log(`API ${endpoint.url} response duration: ${duration} ms`);
                expect(duration).to.be.lessThan(500); // Adjust threshold as needed
    
                // Verify the response status code matches the expected status
                expect(response.status).to.eq(endpoint.expectedStatus);
    
                // Additional validation if necessary (e.g., check the body)
            });
        });
    });
    

    it('should render components quickly', () => {
        const startTime = performance.now();

        cy.get('#emailId') // Adjust the selector to match your component
            .should('be.visible')
            .then(() => {
                const duration = performance.now() - startTime;
                cy.log(`Component render duration: ${duration} ms`);
                expect(duration).to.be.lessThan(500); // Adjust threshold as needed
            });
    });

    // it('should handle API rate limiting gracefully', () => {
    //     const endpoint = '/api/some-endpoint'; // Replace with your actual endpoint

    //     for (let i = 0; i < 10; i++) {
    //         cy.request({
    //             method: 'GET',
    //             url: endpoint,
    //             failOnStatusCode: false, // Allow failures for rate limiting
    //         }).then((response) => {
    //             if (response.status === 429) { // Too Many Requests
    //                 cy.log('Rate limit reached');
    //             } else {
    //                 expect(response.status).to.eq(200);
    //             }
    //         });
    //     }
    // });

    it('should have a low error rate for the homepage', () => {
        cy.request('GET', '/').then((response) => {
            expect(response.status).to.eq(200);
            expect(response.body).to.not.include('error'); // Adjust according to your application
        });
    });

    // it('should load images within a reasonable time', () => {
    //     cy.get('img').each(($img) => {
    //         const src = $img.prop('src');
    //         const startTime = performance.now();

    //         cy.request(src).then((response) => {
    //             const duration = performance.now() - startTime;
    //             cy.log(`Image ${src} load duration: ${duration} ms`);
    //             expect(duration).to.be.lessThan(300); // Adjust threshold as needed
    //             expect(response.status).to.eq(200);
    //         });
    //     });
    // });

    it('should maintain performance under load', () => {
        const userCount = 10; // Simulate 10 concurrent users
    
        for (let i = 0; i < userCount; i++) {
            // Generate random data for each user
            const firstName = `TestUser_${generateRandomString(5)}`;
            const lastName = `LastName_${generateRandomString(5)}`;
            const email = `user_${generateRandomString(8)}@example.com`;
            const payload = `first_name=${firstName}&last_name=${lastName}&email=${email}&password=qazXSW@13`;
    
            // Execute each registration request
            cy.request({
                method: 'POST',
                url: '/api/user/register.php',
                body: payload,
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'accept': 'application/json',
                },
                failOnStatusCode: false,
            }).then((response) => {
                cy.log(`Response status for user ${i + 1}: ${response.status}`);
                expect(response.status).to.eq(201); // Expect 201 Created for successful registration
            });
        }
    });
    
});
