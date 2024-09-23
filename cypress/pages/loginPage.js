import { LOGIN_PAGE_URL } from '../constants/constants';
class LoginPage {
    visit() {
      cy.visit(LOGIN_PAGE_URL);
      cy.viewport(1085, 660);
    }
  
    getEmailInput() {
      return cy.get('input[name="log_email"]');
    }
  
    getPasswordInput() {
      return cy.get('input[name="log_password"]');
    }
  
    getLoginButton() {
      return cy.get('input[name="login_button"]');
    }
  
    getErrorMessage() {
      return cy.get('#log_inv');
    }
  }
  
  export default LoginPage;
  