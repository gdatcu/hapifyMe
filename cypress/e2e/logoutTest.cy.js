import LoginPage from '../pages/loginPage';
import RegisterPage from '../pages/registerPage';
import { BASE_URL } from '../constants/constants';
import HomePage from '../pages/homePage';

describe('Logout Tests', function() {
    beforeEach(function() {
      const loginPage = new LoginPage();
      loginPage.visit(); // Navigate to the login page
      cy.viewport(1085, 660);
    });

    const homePage = new HomePage();
  
    it('should login with valid credentials', function() {
      cy.screenshot('LogoutTest_before_interaction_valid_login');
  
      // Assert that the URL and Page title are correct
      cy.url().should('eq', `${BASE_URL}/login_register.php`);
      cy.title().should('eq', 'Welcome to hapifyMe!');
  
      // Use the custom command with valid credentials
      cy.login();
      // Take a screenshot after login validation
      cy.screenshot('LogoutTest_after_interaction_valid_login');

      cy.logout();
      cy.screenshot('LogoutTest_after_logout');
    });
  });