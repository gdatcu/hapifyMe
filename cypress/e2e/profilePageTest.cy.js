import LoginPage from '../pages/loginPage';
import { BASE_URL } from '../constants/constants';

describe('Profile Page Tests', function() {
  beforeEach(function() {
    const loginPage = new LoginPage();
    loginPage.visit(); // Navigate to the login page
  });

  it('should login with valid credentials', function() {
    cy.screenshot('LoginPageTest_before_interaction_valid_login');
    cy.login();
    // Take a screenshot after login validation
    cy.screenshot('LoginPageTest_after_interaction_valid_login');

    
  });

  
});
