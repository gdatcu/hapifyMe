class LoginPage {
    visit() {
      cy.visit('http://localhost:8080/hapifyMe/login_register.php');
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
      return cy.get('#log_inv'); // Adjust selector as needed
    }
  }
  
  export default LoginPage;
  