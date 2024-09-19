import { getCurrentDate, getRandomString } from '../utils/helpers';
import { BASE_URL } from '../constants/constants';
import { insertUser } from '../support/commands';

describe('User Retrieval and Registration - Database Tests', () => {
  it('should retrieve a user from the MySQL database', () => {
    const email = 'George.datcu@abc.com';  // Test data for user retrieval

    cy.queryDatabase('SELECT * FROM users WHERE email = ?', [email]).then((results) => {
      expect(results).to.have.length(1);
      expect(results[0].first_name).to.equal('George');
      expect(results[0].last_name).to.equal('Datcu');
    });
  });

  it('should insert a new user into the MySQL database', () => {
    // Use the custom command to insert a new user
    cy.insertUser();
  });

});