import LoginPage from '../pages/loginPage';
import HomePage from '../pages/homePage';
import { BASE_URL } from '../constants/constants';

describe('Login Page Tests', function() {
  beforeEach(function() {
    const loginPage = new LoginPage();
    loginPage.visit(); // Navigate to the login page
  });

  it('should login with valid credentials', function() {
    cy.screenshot('LoginPageTest_before_interaction_valid_login');

    // Assert that the URL and Page title are correct
    cy.url().should('eq', BASE_URL);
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

  it('should fail intentionally', () => {
    cy.visit('http://localhost:8080/hapifyMe/non_existent_page'); // Invalid URL
    cy.get('non-existent-element').should('be.visible'); // Non-existent element
  });
  
});