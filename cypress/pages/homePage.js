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
      return cy.xpath('//div[@class="trends"]');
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
      return cy.xpath('(//button[@class="delete_button btn-danger"])[1])');
    }

    getDeleteSecondPostRecordBtn() {
      return cy.xpath('(//button[@class="delete_button btn-danger"])[2]');
    }

    getDeleteThirdPostRecordBtn() {
      return cy.xpath('(//button[@class="delete_button btn-danger"])[3]');
    }

    getNoMorePostsMsg() {
      return cy.xpath("//p[contains(., ' No more posts to show! ')]");
    }

    getCommentsSectionForFirstPost() {
      return cy.xpath("(//div[@class='newsfeedPostOptions']/text()[contains(., 'Comments')])[1]");
    }

    getCommentsSectionForSecondPost() {
      return cy.xpath("(//div[@class='newsfeedPostOptions']/text()[contains(., 'Comments')])[2]");
    }

    getCommentsSectionForThirdPost() {
      return cy.xpath("(//div[@class='newsfeedPostOptions']/text()[contains(., 'Comments')])[3]");
    }

    getLikeBtnForFirstPostRecord() {
      return cy.xpath('//input[@class="comment_like"]');
    }

    getPostBodyForFirstPostRecord() {
      return cy.xpath('(//div[@id="post_body"]/text()[normalize-space()])[1]');
    }

    getPostBodyForSecondPostRecord() {
      return cy.xpath('(//div[@id="post_body"]/text()[normalize-space()])[2]');
    }

    getPostBodyForSecondPostRecord() {
      return cy.xpath('(//div[@id="post_body"]/text()[normalize-space()])[3]');
    }

    getOKBtnOnDeletePostModal() {
      return cy.xpath("//div[@class='modal-footer']/button[text()='OK']");
    }

    getNewCommentTextarea() {
      return cy.xpath("//textarea[@name='post_body']");
    }

    getNewCommentPostBtn() {
      return cy.xpath('//input[contains(@name, "postComment")]');
    }

    getFirstCommentAddedToFirstPostRecord() {
      return cy.xpath('(//div[@class="comment_section"]/br/following-sibling::text()[normalize-space()])[1]')
    }







}
  
  
  export default HomePage;
  