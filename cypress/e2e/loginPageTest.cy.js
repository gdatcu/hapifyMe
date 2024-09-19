import LoginPage from '../pages/loginPage';
import { BASE_URL } from '../constants/constants';
import { login } from '../support/commands';

describe('Login Page Tests', function() {
  beforeEach(function() {
    const loginPage = new LoginPage();
    loginPage.visit(); // Navigate to the login page
  });

  it('should login with valid credentials', function() {
    cy.screenshot('LoginPageTest_before_interaction_valid_login');

    // Assert that the URL and Page title are correct
    cy.url().should('eq', `${BASE_URL}/login_register.php`);
    cy.title().should('eq', 'Welcome to hapifyMe!');

    // Use the custom command with valid credentials
    cy.login();

    // Take a screenshot after login validation
    cy.screenshot('LoginPageTest_after_interaction_valid_login');
  });

  it('should not login with invalid credentials', function() {
    cy.screenshot('LoginPageTest_before_interaction_invalid_login');

    // Use the custom command with invalid credentials
    cy.login({
      username: 'invalid@example.com',
      password: 'invalidPassword',
      expectFailure: true
    });

    // Take a screenshot after invalid login validation
    cy.screenshot('LoginPageTest_after_interaction_invalid_login');
  });
});
