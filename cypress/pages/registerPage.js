class RegisterPage {
   
    getFirstNameInput() {
      return cy.get('input[name="reg_fname"]');
    }

    getLastNameInput() {
      return cy.get('input[name="reg_lname"]');
    }

    getEmailInput() {
      return cy.get('input[name="reg_email"]');
    }

    getConfirmEmailInput() {
      return cy.get('input[name="reg_email2"]');
    }

    getPasswordInput() {
      return cy.get('input[name="reg_password"]');
    }

    getConfirmPasswordInput() {
      return cy.get('input[name="reg_password2"]');
    }

    getErrorMessage() {
      return cy.get('#log_inv');
    }

    getRegisterHereButton() {
      return cy.get('#signup')
    }

    getRegisterButton() {
      return cy.get('input[name="register_button"]');
    }

    getRegistrationConfirmationMessage() {
      return cy.xpath('//span[@style="color: #14C800" and contains(text(), "re all set! Go ahead and login!")]');
    }

    getErrorFnLength() {
      return cy.get('#fn_len');
    }

    getErrorLnLength() {
      return cy.get('#ln_len');
    }

    getErrorInvEmail() {
      return cy.get('#inv_em');
    }

    getErrorEmailInUseMessage() {
      return cy.get('#em_in_use');
    }

    getErrorEmailMatch() {
      return cy.get('#em_match');
    }

    getErrorPasswordMatch() {
      return cy.get('#pass_match');
    }

    getErrorPasswordLen() {
      return cy.get('#pass_len');
    }

    getErrorPasswordCharCheck() {
      return cy.get('#pass_char_check');
    }

    getRegisterPageHeader() {
      return cy.xpath('//h1[contains(., "hapifyMe.")]');
    }
  }
  
  export default RegisterPage;
  