// ***********************************************
// This example commands.js shows you how to
// create various custom commands and overwrite
// existing commands.
//
// For more comprehensive examples of custom
// commands please read more here:
// https://on.cypress.io/custom-commands
// ***********************************************
//
//
// -- This is a parent command --
// Cypress.Commands.add('login', (email, password) => { ... })
//
//
// -- This is a child command --
// Cypress.Commands.add('drag', { prevSubject: 'element'}, (subject, options) => { ... })
//
//
// -- This is a dual command --
// Cypress.Commands.add('dismiss', { prevSubject: 'optional'}, (subject, options) => { ... })
//
//
// -- This will overwrite an existing command --
// Cypress.Commands.overwrite('visit', (originalFn, url, options) => { ... })

// cypress/support/commands.js

import RegisterPage from '../pages/registerPage';
import { getRandomString } from '../utils/helpers';

// Custom command to register a user with default or custom values

Cypress.Commands.add('getIframeBody', (iframeSelector) => {
  return cy.get(iframeSelector)
    .its('0.contentDocument.body')
    .should('not.be.empty')
    .then(cy.wrap);
});

Cypress.Commands.add('registerUser', ({
  firstName = 'John',
  lastName = `Doe${getRandomString()}`,
  email = `${firstName}.${lastName}@example.com`,
  email2 = `${email}`,
  password = 'qazXSW@13',
  password2 = `${password}`,
  expectErrorFnLen = false,
  expectErrorLnLen = false,
  expectErrorInvEm = false,
  expectErrorEmMatch = false,
  expectErrorEmInUse = false,
  expectErrorPasswordMatch = false,
  expectErrorPasswordLen = false,
  expectErrorPasswordCharCheck = false,
    

} = {}) => {
  const registerPage = new RegisterPage();
  
  // Filling out the registration form
  registerPage.getFirstNameInput().type(firstName);
  registerPage.getLastNameInput().type(lastName);
  registerPage.getEmailInput().type(email);
  if(email2 !== '') {
    registerPage.getConfirmEmailInput().type(email2);
  } else registerPage.getConfirmEmailInput().type(email);
  registerPage.getPasswordInput().type(password);
  if(password2 != '') {
    registerPage.getConfirmPasswordInput().type(password2);
  } else registerPage.getConfirmPasswordInput().type(password);
  registerPage.getRegisterButton().click();

  // Conditions for expected failure
  if (expectErrorEmInUse) {
    registerPage.getErrorEmailInUseMessage()
    .should('exist')
    .and('be.visible');
  } else if(expectErrorFnLen) {
    registerPage.getErrorFnLength()
    .should('exist')
    .and('be.visible');
  } else if(expectErrorLnLen) {
    registerPage.getErrorLnLength()
    .should('exist')
    .and('be.visible');
  } else if(expectErrorInvEm) {
    registerPage.getErrorInvEmail()
    .should('exist')
    .and('be.visible');
  } else if(expectErrorEmMatch) {
    registerPage.getErrorEmailMatch()
    .should('exist')
    .and('be.visible');
  } else if(expectErrorPasswordMatch) {
    registerPage.getErrorPasswordMatch()
    .should('exist')
    .and('be.visible');
  } else if(expectErrorPasswordLen) {
    registerPage.getErrorPasswordLen()
    .should('exist')
    .and('be.visible');
  } else if(expectErrorPasswordCharCheck) {
    registerPage.getErrorPasswordCharCheck()
    .should('exist')
    .and('be.visible');
  } else if(expectErrorFnLen && expectErrorLnLen && expectErrorEmInUse && expectErrorPasswordMatch) {
    registerPage.getErrorFnLength()
        .should('exist')
        .and('be.visible');
    registerPage.getErrorLnLength()
        .should('exist')
        .and('be.visible');
    registerPage.getErrorEmailInUseMessage()
        .should('exist')
        .and('be.visible');
    registerPage.getErrorPasswordMatch()
        .should('exist')
        .and('be.visible');
  }
  else {
    // Assertion for a successful registration
        registerPage.getRegistrationConfirmationMessage()
        .should('exist')
        .and('be.visible');       
  }
});

import { VALID_USERNAME, VALID_PASSWORD, BASE_URL } from '../constants/constants';
import LoginPage from '../pages/loginPage';
import HomePage from '../pages/homePage';

// Custom command to log in with default or custom credentials
Cypress.Commands.add('login', ({
  username = VALID_USERNAME,
  password = VALID_PASSWORD,
  expectFailure = false
} = {}) => {
  const loginPage = new LoginPage();

  // Perform login action
  loginPage.getEmailInput().type(username);
  loginPage.getPasswordInput().type(password);
  loginPage.getLoginButton().click();

  // Condition for expected failure
  if (expectFailure) {
    loginPage.getErrorMessage().should('contain.text', 'Email or password was incorrect');
  } else {
    const homePage = new HomePage();
    // Add assertions for successful login
    cy.url().should('eq', `${BASE_URL}/index.php`); // Assuming the home page URL
    homePage.getSearchBar().should('be.visible');
  }
});

// Custom command to log in with default or custom credentials
Cypress.Commands.add('logout', ({
} = {}) => {
  const homePage = new HomePage();
  const registerPage = new RegisterPage();
  
  // Perform logout action
  homePage.getLogoutButton().click();
  cy.url().should('eq', `${BASE_URL}/login_register.php`);
  registerPage.getRegisterPageHeader().should('be.visible');
  
});

// Custom command to query the database
Cypress.Commands.add('queryDatabase', (query, values) => {
  cy.task('queryDatabase', { query, values });
});

import { getCurrentDate } from '../utils/helpers';
// Custom command to insert a user into the database
Cypress.Commands.add('insertUser', ({
  firstName = 'Jane',
  lastName = `Doe${Cypress._.random(0, 1e6)}`,
  email = `jane.doe${Cypress._.random(0, 1e6)}@example.com`,
  username = `jane.doe${Cypress._.random(0, 1e6)}`,
  password = '3ebf0b2711c80d724a6b5413abf37c8c',
  signupDate = getCurrentDate(),
  profilePic = 'assets/images/profile_pics/defaults/head_emerald.png',
  numPosts = 0,
  numLikes = 0,
  userClosed = 'no',
  friendArray = ','
} = {}) => {
  const query = `
    INSERT INTO users 
    (first_name, last_name, username, email, password, signup_date, profile_pic, num_posts, num_likes, user_closed, friend_array)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`;
  
  const values = [firstName, lastName, username, email, password, signupDate, profilePic, numPosts, numLikes, userClosed, friendArray];
  
  cy.queryDatabase(query, values).then((result) => {
    expect(result.affectedRows).to.equal(1);
  });


});
  
