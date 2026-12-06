const APP_ID = 'com.qualiadept.hapifyme';

async function findByTestIdOrLabel(testId: string, label?: string) {
  const parts = [
    `@resource-id="${testId}"`,
    `@resource-id="${APP_ID}:id/${testId}"`,
    `@content-desc="${testId}"`,
  ];
  if (label) {
    parts.push(`@content-desc="${label}"`);
  }
  return $(`//*[${parts.join(' or ')}]`);
}

describe('Layer 5 — hapifyMe Native Android E2E (Appium + UiAutomator2)', () => {
  it('launches cleanly and renders the Login screen with accessible inputs', async () => {
    const emailInput = await findByTestIdOrLabel('login-email', 'Email or username');
    const passwordInput = await findByTestIdOrLabel('login-password', 'Password');
    const submitBtn = await findByTestIdOrLabel('login-submit', 'Sign in');

    await emailInput.waitForDisplayed({ timeout: 30_000 });
    await passwordInput.waitForDisplayed({ timeout: 10_000 });
    await submitBtn.waitForDisplayed({ timeout: 10_000 });
  });

  it('validates empty credentials client-side without crashing', async () => {
    const submitBtn = await findByTestIdOrLabel('login-submit', 'Sign in');
    await submitBtn.waitForDisplayed({ timeout: 15_000 });
    await submitBtn.click();

    const errorMsg = await $('//*[contains(@text, "Please enter both")]');
    await errorMsg.waitForDisplayed({ timeout: 10_000 });
  });

  it('navigates from Login to Register screen and returns back', async () => {
    const goRegister = await findByTestIdOrLabel('login-go-register');
    await goRegister.waitForDisplayed({ timeout: 10_000 });
    await goRegister.click();

    const registerHeading = await $('//*[contains(@text, "Create Account") or contains(@text, "Sign Up") or contains(@text, "Register")]');
    await registerHeading.waitForDisplayed({ timeout: 15_000 });

    await driver.back();

    const emailInput = await findByTestIdOrLabel('login-email', 'Email or username');
    await emailInput.waitForDisplayed({ timeout: 15_000 });
  });

  it('survives terminateApp and activateApp cleanly with UI restored', async () => {
    // Pause ~1000ms before terminateApp so Android flushes local state to disk
    await driver.pause(1000);
    await driver.terminateApp(APP_ID);
    await driver.pause(500);
    await driver.activateApp(APP_ID);

    const emailInput = await findByTestIdOrLabel('login-email', 'Email or username');
    await emailInput.waitForDisplayed({ timeout: 30_000 });
  });

  it('completes authenticated tab navigation and session persistence when test credentials are provided', async function () {
    const testEmail = process.env.HAPIFYME_TEST_EMAIL;
    const testPassword = process.env.HAPIFYME_TEST_PASSWORD;
    if (!testEmail || !testPassword) {
      this.skip();
      return;
    }

    const emailInput = await findByTestIdOrLabel('login-email', 'Email or username');
    const passwordInput = await findByTestIdOrLabel('login-password', 'Password');
    const submitBtn = await findByTestIdOrLabel('login-submit', 'Sign in');

    await emailInput.setValue(testEmail);
    await passwordInput.setValue(testPassword);
    await submitBtn.click();

    const profileTab = await findByTestIdOrLabel('tab-profile', 'Profile');
    await profileTab.waitForDisplayed({ timeout: 25_000 });
    await profileTab.click();

    const profileHandle = await findByTestIdOrLabel('profile-handle');
    await profileHandle.waitForDisplayed({ timeout: 15_000 });

    // Verify JWT session persists across terminateApp + activateApp
    await driver.pause(1000);
    await driver.terminateApp(APP_ID);
    await driver.pause(500);
    await driver.activateApp(APP_ID);

    const feedTabAfterRestart = await findByTestIdOrLabel('tab-feed', 'Feed');
    await feedTabAfterRestart.waitForDisplayed({ timeout: 30_000 });
  });
});
