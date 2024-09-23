class HomePage {
    getSearchBar() {
      return cy.get('.search');
    }

    getLogoutButton() {
      return cy.get('#logout_button');
    }
  }
  
  export default HomePage;
  