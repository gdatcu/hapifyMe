import LoginPage from '../pages/loginPage';
import HomePage from '../pages/homePage';

describe('Profile Page Tests', function() {
  beforeEach(function() {
    const loginPage = new LoginPage();
    loginPage.visit(); // Navigate to the login page
  });

  const homePage = new HomePage();
  it('should login with valid credentials', function() {
    cy.screenshot('LoginPageTest_before_interaction_valid_login');
    cy.login();
    // Take a screenshot after login validation
    cy.screenshot('LoginPageTest_after_interaction_valid_login');
    
    // Add assertions for successful login
    cy.url().should('eq', `${BASE_URL}/index.php`);

    homePage.getSearchBar()
        .should('be.visible')
        .should('be.enabled');

    homePage.getMagnifyingGlassBtn()
        .should('be.visible')
        .should('be.enabled');

    homePage.getLogoLink()
        .should('be.visible')
        .should('be.enabled');
    
    homePage.getUserPosts()
        .should('be.visible')
        .and('contain.text', 'Posts:');

    homePage.getUserLikes()
        .should('be.visible')
        .and('contain.text', 'Likes: ');

    homePage.getUserFullName()
        .should('be.visible')
        .and('contain.text', 'George Datcu');
    
    homePage.getUserTrendingWords()
        .should('be.visible');

    homePage.getTextareaBox()
        .should('be.visible')
        .type("This is a post added by automated testing framework!");
    
    homePage.getPostBtn()
        .click()

        homePage.getTextareaBox()
        .should('be.visible')
        .type("This is another post added by automated testing framework!");
    
    homePage.getPostBtn()
        .click()

    homePage.getFirstPostRecord()
        .should('be.visible');

    homePage.getPostBodyForFirstPostRecord()
        .should('be.visible')
        .should('have.text', 'This is another post added by automated testing framework!');

    homePage.getPostBodyForSecondPostRecord()
        .should('be.visible')
        .should('have.text', 'This is a post added by automated testing framework!');

    homePage.getDeleteFirstPostRecordBtn()
        .click();
    homePage.getOKBtnOnDeletePostModal()
        .click();
    homePage.getLogoLink()
        .click();
    homePage.getPostBodyForFirstPostRecord()
        .should('be.visible')
        .should('have.text', 'This is a post added by automated testing framework!');

    homePage.getCommentsSectionForFirstPost()
        .click();
    homePage.getNewCommentTextarea()
        .should('be.visible')
        .type("This is a comment added by automated testing framework!");
    homePage.getNewCommentPostBtn()
        .click();
    homePage.getFirstCommentAddedToFirstPostRecord()
        .should('contain', 'This is a comment added by automated testing framework!');
    
  });

  
});
