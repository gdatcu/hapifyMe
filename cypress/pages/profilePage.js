
class ProfilePage {

    getNewsfeedTab() {
        return cy.xpath('//ul/li[1]');
    }
  
    getMessagesTab() {
        return cy.xpath('//ul/li[2]');
    }

    getPostSomethingBtn() {
        return cy.xpath('//input[@value="Post Something"]');
      }

    getPostSmthModal() {
        return cy.xpath('//div[@class="modal-content"]');

    }

    getPostSmthModal() {
        return cy.xpath('//div[@class="modal-content"]');

    }

    getTextareaProfile() {
        return cy.xpath('//div/textarea[@name="post_body"]');

    }

    getProfilePostBtn() {
        return cy.get('#submit_profile_post')
    }

    getCloseProfilePostBtn() {
        return cy.xpath('//button[text()="Close"]')
    }
  
  }
  
  export default ProfilePage;
  