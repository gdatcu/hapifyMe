class HomePage {
    getSearchBar() {
      return cy.get('.search');
    }

    getLogoutButton() {
      return cy.xpath('//i[contains(@class, "fa-sign-out")]');
    }

    getLogoLink() {
      return cy.xpath('//div[@class="logo"]/a');
    }

    getSearchBarInput() {
      return cy.xpath("//input[@placeholder='Search...']");
    }

    getMagnifyingGlassBtn() {
      return cy.xpath('//div[@class="search"]/form/div/img');
    }

    getNavUserLink() {
      return cy.xpath('//nav/a[1]');
    }

    getNavHomeLink() {
      return cy.xpath('//nav/a[2]');
    }

    getNavMessagesLink() {
      return cy.xpath('//nav/a[3]');
    }

    getNavHomeNotificationsLink() {
      return cy.xpath('//nav/a[4]');
    }

    getNavFriendReqLink() {
      return cy.xpath('//nav/a[5]');
    }

    getNavAccountSettingsLink() {
      return cy.xpath('//nav/a[6]');
    }

    getNavAccountSettingsLink() {
      return cy.xpath('//nav/a[6]');
    }

    getNavLogoutLink() {
      return cy.xpath('//nav/a[7]');
    }

    getUserProfileDetails() {
      return cy.xpath('//div[@class="user_details column"][1]');
    }

    getUserTrendingWords() {
      return cy.xpath('//div[@class="user_details column"][2]');
    }

    getUserFullName() {
      return cy.xpath("//div[@class='user_details_left_right']/a");
    }

    getUserPosts() {
      return cy.xpath("//div[@class='user_details_left_right']/text()[contains(., 'Posts')]");
    }

    getUserLikes() {
      return cy.xpath("//div[@class='user_details_left_right']/text()[contains(., 'Likes')]");
    }
    
    







}
  
  
  export default HomePage;
  