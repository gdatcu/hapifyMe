import LoginPage from '../pages/loginPage';
import HomePage from '../pages/homePage';
import RegisterPage from '../pages/registerPage';
import { BASE_URL, VALID_USERNAME, VALID_PASSWORD } from '../constants/constants';

describe('Register Page Tests', function() {
  beforeEach(function() {
    const loginPage = new LoginPage();
    loginPage.visit(); // Navigate to the login page
  });

  function getRandomString(length = 5) {
    const characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let result = '';
    
    for (let i = 0; i < length; i++) {
      result += characters.charAt(Math.floor(Math.random() * characters.length));
    }
    
    return result;
  }

  it('should register with valid credentials', function() {
    const loginPage = new LoginPage();
    const homePage = new HomePage();
    const registerPage = new RegisterPage();

    // Take a screenshot before any interactions
    cy.screenshot('RegisterPageTest_before_interaction_valid_register');

    // Assert that the URL and Page title are correct
    cy.url().should('eq', BASE_URL);
    cy.title().should('eq', 'Welcome to hapifyMe!');

    // Go to Register Form
    registerPage.getRegisterHereButton().click();

    
    // Perform Registration action
    const first_name = 'jane';
    const randomString = getRandomString();
    const last_name = `doe${randomString}`;
    const email = `${first_name}.${last_name}@abc.com`;
    const password = 'qazXSW13';

    registerPage.getFirstNameInput().type(first_name);
    registerPage.getLastNameInput().type(last_name);
    registerPage.getEmailInput().type(email);
    registerPage.getConfirmEmailInput().type(email);
    registerPage.getPasswordInput().type(password);
    registerPage.getConfirmPasswordInput().type(password);
    cy.screenshot('RegistrationPageTest_before_before_submitting_form');
    registerPage.getRegisterButton().click();

    // Add assertions for successful redirection to registration page
    cy.url().should('eq', 'http://localhost:8080/hapifyMe/login_register.php'); // registration page URL
    registerPage.getRegistrationConfirmationMessage()
      .should('exist')
      .and('be.visible');

    // Take a screenshot after login validation
    cy.screenshot('RegistrationPageTest_after_interaction_valid_login');
  });


  it('should not register with invalid credentials - email already in use', function() {
    const loginPage = new LoginPage();
    const homePage = new HomePage();
    const registerPage = new RegisterPage();

    // Take a screenshot before any interactions
    cy.screenshot('RegisterPageTest_before_interaction_invalid_register');

    // Assert that the URL and Page title are correct
    cy.url().should('eq', BASE_URL);
    cy.title().should('eq', 'Welcome to hapifyMe!');

    // Go to Register Form
    registerPage.getRegisterHereButton().click();

    
    // Perform Registration action
    const first_name = 'jane';
    const randomString = getRandomString();
    const last_name = `doe${randomString}`;
    const email = 'george.datcu@abc.com';
    const password = 'qazXSW13';

    registerPage.getFirstNameInput().type(first_name);
    registerPage.getLastNameInput().type(last_name);
    registerPage.getEmailInput().type(email);
    registerPage.getConfirmEmailInput().type(email);
    registerPage.getPasswordInput().type(password);
    registerPage.getConfirmPasswordInput().type(password);
    cy.screenshot('RegistrationPageTest_before_submiting_form');
    registerPage.getRegisterButton().click();

    // Add assertions for successful redirection to registration page
    registerPage.getErrorEmailInUseMessage()
      .should('exist')
      .and('be.visible');

    // Take a screenshot after login validation
    cy.screenshot('RegistrationPageTest_after_interaction_valid_login');
  });

});