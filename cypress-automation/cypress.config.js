const mysql = require('mysql2/promise');
const { defineConfig } = require('cypress');

module.exports = defineConfig({
  e2e: {
    setupNodeEvents(on, config) {
      // Implementing the task for querying the MySQL database
      on('task', {
        queryDatabase({ query, values }) {
          const connection = mysql.createConnection({
            host: 'localhost',
            user: 'root',
            password: 'qazXSW@13',
            database: 'social'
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
    baseUrl: 'http://localhost:8080/hapifyMe/',  // Change this to match your web app's URL
    supportFile: false,  // Disable the support file
  }
});
