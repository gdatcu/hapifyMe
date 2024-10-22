
class MessagesPage {

    getMessagesBox() {
        return cy.get('#messages_div');
    }

    getMessagesHeader() {
        return cy.xpath("//div[@id='messages_div']/h4");
    }

    getLoadedMessages() {
        return cy.get("#scroll_messages");
    }

    getLastMessage() {
        return cy.xpath('//*[@id="scroll_messages"]/div[@class="message"][last()]');
    }

    getMessageBeforeLastOne() {
        return cy.xpath('//*[@id="scroll_messages"]/div[@class="message"][last()-1]');
    }

    getMessageTextarea() {
        return cy.get("#message_textarea");
    }

    getSendMessageBtn() {
        return cy.get('#message_submit');
    }
  
  }
  
  export default MessagesPage;
  