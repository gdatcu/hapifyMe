class HomePage {
    getSearchBar() {
      return cy.get('#search_text_input');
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
      return cy.xpath("//div[@class='button_holder']/img");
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
      return cy.xpath('//div[@class="trends"]');
    }

    getUserFullName() {
      return cy.xpath("//div[@class='user_details_left_right']/a");
    }

    getUserDetailsLeftRight() {
      return cy.xpath("//div[@class='user_details_left_right']");
    }

    getUserPosts() {
      // to be fixed
      return cy.xpath("//div[@class='user_details_left_right']/text()[contains(., 'Posts')]");
    }

    getUserLikes() {
      // to be fixed
      return cy.xpath("//div[@class='user_details_left_right']/text()[contains(., 'Likes')]");
    }
    
    getChooseFileBtn() {
      return cy.get("#fileToUpload");
    }

    getTextareaBox() {
      return cy.get("#post_text");
    }

    getPostBtn() {
      return cy.get("#post_button");
    }

    getFirstPostRecord() {
      return cy.xpath('//div[@class="status_post"][1]');
    }

    getSecondPostRecord() {
      return cy.xpath('//div[@class="status_post"][2]');
    }

    getThirdPostRecord() {
      return cy.xpath('//div[@class="status_post"][3]');
    }

    getDeleteFirstPostRecordBtn() {
      return cy.xpath('//button[@class="delete_button btn-danger"]').eq(0);
    }

    getDeleteSecondPostRecordBtn() {
      return cy.xpath('//button[@class="delete_button btn-danger"]').eq(1);
    }

    getDeleteThirdPostRecordBtn() {
      return cy.xpath('//button[@class="delete_button btn-danger"]').eq(2);
    }

    getNoMorePostsMsg() {
      return cy.xpath("//p[contains(., ' No more posts to show! ')]");
    }

    getCommentsSectionForFirstPost() {
      return cy.xpath('//span[@class="comments_count"]').eq(0);
    }

    getCommentsSectionForSecondPost() {
      return cy.xpath('//span[@class="comments_count"]').eq(1);
    }

    getCommentsSectionForThirdPost() {
      return cy.xpath('//span[@class="comments_count"]').eq(2);
    }

    getLikeBtnForFirstPostRecord() {
      return cy.xpath('//input[@class="comment_like"]');
    }

    getPostBodyForFirstPostRecord() {
      return cy.xpath("(//span[@class='post_body_content'])[1]");
    }

    getPostBodyForSecondPostRecord() {
      return cy.xpath("(//span[@class='post_body_content'])[2]");
    }

    getPostBodyForThirdPostRecord() {
      return cy.xpath("(//span[@class='post_body_content'])[3]");
    }

    getOKBtnOnDeletePostModal() {
      return cy.xpath("//div[@class='modal-footer']/button[text()='OK']");
    }

    getNewCommentTextareaXpath() {
      // return cy.xpath("//textarea[@name='post_body']");
      return 'textarea[name="post_body"]';
    }

    getNewCommentPostBtnXpath() {
      return 'input[value="Post"]';
    }

    getFirstCommentAddedToFirstPostRecordXpath() {
      return 'span[class="comment_body"]';
    }







}
  
  
  export default HomePage;
  