const mysql = require('mysql2/promise');
const { defineConfig } = require('cypress');

module.exports = defineConfig({
  e2e: {
    video: true, // Enable video recording for all tests
    supportFile: 'cypress/support/e2e.js',
    reporter: 'mochawesome',
    reporterOptions: {
      reportDir: 'cypress/reports',
      overwrite: true,
      html: true,
      json: true
    },
    setupNodeEvents(on, config) {
      // Implementing the task for querying the MySQL database
      on('task', {
        queryDatabase({ query, values }) {
          const connection = mysql.createConnection({
            host: 'localhost',
            // host: 'glc43.hostico.ro'
            // host: '188.241.222.114'
            // host: 'glc43.hostico.ro',
            user: 'ggehgokt_adm',
            password: 'qazXSW@1393',
            database: 'ggehgokt_testsocial'
          });

          return connection.then(conn => {
            return conn.execute(query, values).then(([rows]) => {
              conn.end();
              return rows;
            });
          });
        }
      });
    },
    // Specify your base URL if needed
    baseUrl: 'https://apps.qualiadept.eu/hapifyme/',  // Change this to match your web app's URL
  }
});
