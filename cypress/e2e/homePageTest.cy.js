import LoginPage from '../pages/loginPage';
import HomePage from '../pages/homePage';
import { getRandomSentence } from '../utils/helpers';

describe('Home Page Tests', function() {
  beforeEach(function() {
    const loginPage = new LoginPage();
    loginPage.visit(); // Navigate to the login page

    cy.clearCookies();
    cy.clearLocalStorage();

    // Optionally clear session storage
    cy.window().then((win) => {
      win.sessionStorage.clear();
    });

  });

  const homePage = new HomePage();

  const sentence1 = getRandomSentence();
  const sentence2 = getRandomSentence();
  const sentence3 = getRandomSentence();
 

  it('1. Checks on HomePage', function() {
    cy.screenshot('LoginPageTest_before_interaction_valid_login');
    cy.login();

    homePage.getUserDetailsLeftRight()
        .should('exist');

    homePage.getUserFullName()
        .should('be.visible');
        // .and('contain.text', 'George Datcu');

  }); 

  it('2. Add Posts', function() {
    cy.login();

    homePage.getTextareaBox()
        .should('be.visible')
        .type(sentence1);

        cy.log(sentence1);
    
    homePage.getPostBtn()
        .click();

        homePage.getTextareaBox()
        .should('be.visible')
        .type(sentence2);

        cy.log(sentence2);

    
    homePage.getPostBtn()
        .click();

    homePage.getFirstPostRecord()
        .should('be.visible');

    homePage.getPostBodyForFirstPostRecord()
        .should('be.visible')
        .should('have.text', sentence2);

    homePage.getPostBodyForSecondPostRecord()
        .should('be.visible')
        .should('have.text', sentence1);

    
  });

  it('3. Delete a Post', function() {
    cy.login();
    homePage.getDeleteFirstPostRecordBtn()
        .click();

    homePage.getOKBtnOnDeletePostModal()
        .click();
    
    cy.reload();   

    homePage.getPostBodyForFirstPostRecord()
        .should('be.visible')
        .should('have.text', sentence1);

  });

  it('4. Comments - Add comments to posts', function() {
    cy.login();
    
    homePage.getCommentsSectionForFirstPost()
        .click();
        
    cy.getIframeBody('#comment_iframe')
        .find(homePage.getNewCommentTextareaXpath())  // Find the textarea inside the iframe by name attribute
        .first()  // In case there are multiple, select the first textarea
        .should('be.visible')  // Ensure the textarea is visible
        .type(sentence3);

    cy.getIframeBody('#comment_iframe')
        .find(homePage.getNewCommentPostBtnXpath())
        .first()
        .click();
    
    cy.wait(3000);
  });
    
    
    it('5. Comments - Check that comments have been added correctly', function() {
        cy.login();
        homePage.getCommentsSectionForFirstPost()
        .click();
        cy.getIframeBody('#comment_iframe')
            .find(homePage.getFirstCommentAddedToFirstPostRecordXpath())
            .first()
            .should('have.text', sentence3);
    });
  
});
