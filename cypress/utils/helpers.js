
export function getCurrentDate() {
  const date = new Date();
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0'); // Adding 1 since getMonth() returns 0-11
  const day = String(date.getDate()).padStart(2, '0');
  
  return `${year}-${month}-${day}`;
}

export function getRandomString(length = 5) {
    const characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    return Array.from({ length }, () => characters.charAt(Math.floor(Math.random() * characters.length))).join('');
  }

  export function getRandomSentence() {
    const subjects = [
      'The cat', 'A dog', 'My friend', 'The teacher', 'The programmer', 
      'An artist', 'The scientist', 'A child', 'The doctor', 'The student', 
      'A musician', 'The athlete', 'A bird', 'The engineer', 'A robot'
    ];
  
    const verbs = [
      'jumps over', 'runs to', 'codes', 'teaches', 'explores', 
      'paints', 'builds', 'discovers', 'examines', 'plays', 
      'writes', 'sings', 'reads', 'flies over', 'calculates'
    ];
  
    const objects = [
      'the fence', 'a project', 'the computer', 'the lesson', 'the world', 
      'a masterpiece', 'the lab', 'a book', 'the puzzle', 'a song', 
      'a novel', 'the algorithm', 'a solution', 'a plane', 'the equation'
    ];
  
    const adverbs = [
      'quickly', 'happily', 'silently', 'angrily', 'eagerly', 
      'carefully', 'creatively', 'brilliantly', 'thoughtfully', 'confidently', 
      'passionately', 'suddenly', 'unexpectedly', 'gracefully', 'effortlessly'
    ];
  
    // Randomly select one word from each array
    const randomSubject = subjects[Math.floor(Math.random() * subjects.length)];
    const randomVerb = verbs[Math.floor(Math.random() * verbs.length)];
    const randomObject = objects[Math.floor(Math.random() * objects.length)];
    const randomAdverb = adverbs[Math.floor(Math.random() * adverbs.length)];
  
    // Combine the words into a sentence
    return `${randomSubject} ${randomVerb} ${randomObject} ${randomAdverb}.`;
  }
  
  