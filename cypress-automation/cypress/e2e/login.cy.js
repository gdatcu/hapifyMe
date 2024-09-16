import LoginPage from '../pages/loginPage';
import HomePage from '../pages/homePage';
import { BASE_URL, VALID_USERNAME, VALID_PASSWORD } from '../constants/constants';

describe('Login Page Tests', function() {
  beforeEach(function() {
    const loginPage = new LoginPage();
    loginPage.visit(); // Navigate to the login page
  });

  it('should login with valid credentials', function() {
    const loginPage = new LoginPage();
    const homePage = new HomePage();

    // Take a screenshot before any interactions
    cy.screenshot('LoginPageTest_before_interaction_valid_login');

    // Assert that the URL and Page title are correct
    cy.url().should('eq', BASE_URL);
    cy.title().should('eq', 'Welcome to hapifyMe!');

    // Perform login action
    loginPage.getEmailInput().type(VALID_USERNAME);
    loginPage.getPasswordInput().type(VALID_PASSWORD);
    loginPage.getLoginButton().click();

    // Add assertions for successful login
    cy.url().should('eq', 'http://localhost:8080/hapifyMe/index.php'); // Assuming the home page URL
    homePage.getSearchBar().should('be.visible');

    // Take a screenshot after login validation
    cy.screenshot('LoginPageTest_after_interaction_valid_login');
  });

  it('should not login with invalid credentials', function() {
    const loginPage = new LoginPage();

    // Take a screenshot before any interactions
    cy.screenshot('LoginPageTest_before_interaction_invalid_login');

    // Perform invalid login action
    loginPage.getEmailInput().type('invalid@example.com');
    loginPage.getPasswordInput().type('invalidPassword');
    loginPage.getLoginButton().click();

    // Add assertions for failed login
    cy.url().should('eq', BASE_URL);
    cy.title().should('eq', 'Welcome to hapifyMe!');
    loginPage.getErrorMessage().should('contain.text', 'Email or password was incorrect');

    // Take a screenshot after invalid login validation
    cy.screenshot('LoginPageTest_after_interaction_invalid_login');
  });
});