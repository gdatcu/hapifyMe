class HomePage {
    getSearchBar() {
      return cy.get('.search');
    }

    getLogoutButton() {
      return cy.xpath('//i[contains(@class, "fa-sign-out")]');
    }
  }
  
  export default HomePage;
  