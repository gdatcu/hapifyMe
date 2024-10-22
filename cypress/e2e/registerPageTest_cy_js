import LoginPage from '../pages/loginPage';
import RegisterPage from '../pages/registerPage';
import { BASE_URL } from '../constants/constants';

describe('Register Page Tests', function() {
  beforeEach(function() {
    const loginPage = new LoginPage();
    loginPage.visit(); // Navigate to the login page
    cy.viewport(1085, 660);
  });

  it('should register with valid credentials', function() {
    cy.screenshot('RegisterPageTest_before_interaction_valid_register');

    // Assert URL and Page title
    cy.url().should('eq',  `${BASE_URL}/login_register.php`);
    cy.title().should('eq', 'Welcome to hapifyMe!');

    // Go to Register Form and perform registration
    const registerPage = new RegisterPage();
    registerPage.getRegisterHereButton().click();

    // Use the custom command with default values
    cy.registerUser();

    // Take a screenshot after registration validation
    cy.screenshot('RegistrationPageTest_after_valid_register');
  });

  it('should not register with invalid credentials - Invalid length of First name', function() {
    cy.screenshot('RegisterPageTest_before_interaction_invalid_register_invalid_fn');

    // Assert URL and Page title
    cy.url().should('eq',  `${BASE_URL}/login_register.php`);
    cy.title().should('eq', 'Welcome to hapifyMe!');

    const registerPage = new RegisterPage();
    registerPage.getRegisterHereButton().click();

    // Use the custom command with an invalid First Name
    cy.registerUser({
      firstName: 'J',
      expectErrorFnLen: true
    });

    // Take a screenshot after the failure validation
    cy.screenshot('RegistrationPageTest_after_invalid_register_invalid_fn');
  });

  it('should not register with invalid credentials - Invalid length of Last name', function() {
    cy.screenshot('RegisterPageTest_before_interaction_invalid_register_invalid_ln');

    // Assert URL and Page title
    cy.url().should('eq',  `${BASE_URL}/login_register.php`);
    cy.title().should('eq', 'Welcome to hapifyMe!');

    const registerPage = new RegisterPage();
    registerPage.getRegisterHereButton().click();

    // Use the custom command with an invalid Last Name
    cy.registerUser({
      lastName: 'J',
      expectErrorLnLen: true
    });

    // Take a screenshot after the failure validation
    cy.screenshot('RegistrationPageTest_after_invalid_register_invalid_ln');
  });

  
  it('should not register with invalid credentials - Email already in use', function() {
    cy.screenshot('RegisterPageTest_before_interaction_invalid_register_email_in_use');

    // Assert URL and Page title
    cy.url().should('eq',  `${BASE_URL}/login_register.php`);
    cy.title().should('eq', 'Welcome to hapifyMe!');

    const registerPage = new RegisterPage();
    registerPage.getRegisterHereButton().click();

    // Use the custom command with an email that's already in use
    cy.registerUser({
      email: 'george.datcu@abc.com',
      email2: 'george.datcu@abc.com',
      expectErrorEmInUse: true
    });

    // Take a screenshot after the failure validation
    cy.screenshot('RegistrationPageTest_after_invalid_register_email_in_use');
  });

  it('should not register with invalid credentials - Invalid email format', function() {
    cy.screenshot('RegisterPageTest_before_interaction_invalid_register_invalid_email_format');

    // Assert URL and Page title
    cy.url().should('eq',  `${BASE_URL}/login_register.php`);
    cy.title().should('eq', 'Welcome to hapifyMe!');

    // Go to Register Form and attempt registration with an invalid email format
    const registerPage = new RegisterPage();
    registerPage.getRegisterHereButton().click();

    // Use the custom command with an invalid email
    cy.registerUser({
      email: 'Jon.doe@12',
      expectErrorInvEm: true
    });

    // Take a screenshot after the failure validation
    cy.screenshot('RegistrationPageTest_after_invalid_register_invalid_email_format');
  });

  it('should not register with invalid credentials - Emails do not match', function() {
    cy.screenshot('RegisterPageTest_before_interaction_invalid_register_emails_dont_match');

    // Assert URL and Page title
    cy.url().should('eq',  `${BASE_URL}/login_register.php`);
    cy.title().should('eq', 'Welcome to hapifyMe!');

    const registerPage = new RegisterPage();
    registerPage.getRegisterHereButton().click();

    // Use the custom command with two different emails
    cy.registerUser({
      email: 'Jon.doe@12.com',
      email2: 'Jane.doe@123.com',
      expectErrorEmMatch: true
    });

    // Take a screenshot after the failure validation
    cy.screenshot('RegistrationPageTest_after_invalid_register_emails_dont_match');
  });


  it('should not register with invalid credentials - Passwords do not match', function() {
    cy.screenshot('RegisterPageTest_before_interaction_invalid_register_passwords_dont _match');

    // Assert URL and Page title
    cy.url().should('eq',  `${BASE_URL}/login_register.php`);
    cy.title().should('eq', 'Welcome to hapifyMe!');

    const registerPage = new RegisterPage();
    registerPage.getRegisterHereButton().click();

    // Use the custom command with two different passwords
    cy.registerUser({
      password: 'qazXSW123',
      password2: 'qazXSW',
      expectErrorPasswordMatch: true
    });

    // Take a screenshot after the failure validation
    cy.screenshot('RegistrationPageTest_after_invalid_register_passwords_dont _match');
  });

  it('should not register with invalid credentials - Passwords with invalid characters', function() {
    cy.screenshot('RegisterPageTest_before_interaction_invalid_register_passwords_with_invalid_characters');

    // Assert URL and Page title
    cy.url().should('eq',  `${BASE_URL}/login_register.php`);
    cy.title().should('eq', 'Welcome to hapifyMe!');

    const registerPage = new RegisterPage();
    registerPage.getRegisterHereButton().click();

    // Use the custom command with an invalid format for passwords
    cy.registerUser({
      password: 'qazXYZ@!-.:,',
      expectErrorPasswordCharCheck: true
    });

    // Take a screenshot after the failure validation
    cy.screenshot('RegistrationPageTest_after_invalid_register_passwords_with_invalid_characters');
  });

  it('should not register with invalid credentials - Invalid input for all fields', function() {
    cy.screenshot('RegisterPageTest_before_interaction_invalid_register_invalid_input_for_all_fields');

    // Assert URL and Page title
    cy.url().should('eq',  `${BASE_URL}/login_register.php`);
    cy.title().should('eq', 'Welcome to hapifyMe!');

    const registerPage = new RegisterPage();
    registerPage.getRegisterHereButton().click();

    // Use the custom command with invalid input for all fields
    cy.registerUser({
      firstName: '1',
      lastName: '2',
      email: 'george.datcu@abc.com',
      email2: 'george.datcu@abc.com',
      password: 'qazXYZ',
      password2: 'qazXSW12',
      expectErrorFnLen: true,
      expectErrorLnLen: true,
      expectErrorEmInUse: true,
      expectErrorPasswordMatch: true
    });

    // Take a screenshot after the failure validation
    cy.screenshot('RegistrationPageTest_after_invalid_register_invalid_register_invalid_input_for_all_fields');
  });
});