import LoginPage from '../pages/loginPage';
import HomePage from '../pages/homePage';
import { BASE_URL, VALID_USERNAME, VALID_PASSWORD } from '../constants/constants';

describe('User retrival and registration - Database Tests', () => {

  function getCurrentDate() {
    const date = new Date();
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0'); // Adding 1 since getMonth() returns 0-11
    const day = String(date.getDate()).padStart(2, '0');
    
    return `${year}-${month}-${day}`;
  }

  function getRandomString(length = 5) {
    const characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let result = '';
    
    for (let i = 0; i < length; i++) {
      result += characters.charAt(Math.floor(Math.random() * characters.length));
    }
    
    return result;
  }

  it('should retrieve users from the MySQL database', () => {
    const query = 'SELECT * FROM users WHERE email = ?'
    const values = ['George.datcu@abc.com']

    cy.task('queryDatabase', { query, values }).then((results) => {
      expect(results).to.have.length(1)
      expect(results[0].first_name).to.equal('George')
      expect(results[0].last_name).to.equal('Datcu')
    })
  })

  it('should insert a new user into the MySQL database', () => {
    const query = 'INSERT INTO users (first_name, last_name, username, email, password, signup_date, profile_pic, num_posts, num_likes, user_closed, friend_array) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    const signupDate = getCurrentDate();
    const randomString = getRandomString(); // Generate random string
    const values = ['Jane', `Doe${randomString}`, `jane.doe${randomString}`, `jane.doe${randomString}@example.com`, '3ebf0b2711c80d724a6b5413abf37c8c', signupDate, 'assets/images/profile_pics/defaults/head_emerald.png', '0', '0', 'no', ',']

    cy.task('queryDatabase', { query, values }).then((result) => {
      expect(result.affectedRows).to.equal(1)
    })
  })
})