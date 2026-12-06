import path from 'node:path';

const apkPath =
  process.env.APK_PATH ||
  path.resolve(process.cwd(), 'mobile/releases/hapifyMe-latest.apk');

export const config = {
  runner: 'local',
  hostname: process.env.APPIUM_HOST || '127.0.0.1',
  port: Number(process.env.APPIUM_PORT || 4723),
  path: '/',
  specs: ['./app.e2e.ts'],
  maxInstances: 1,
  logLevel: 'warn',
  bail: 0,
  waitforTimeout: 20_000,
  connectionRetryTimeout: 120_000,
  connectionRetryCount: 3,
  framework: 'mocha',
  reporters: ['spec'],
  mochaOpts: {
    ui: 'bdd',
    timeout: 120_000,
  },
  capabilities: [
    {
      platformName: 'Android',
      'appium:automationName': 'UiAutomator2',
      'appium:deviceName': process.env.ANDROID_DEVICE_NAME || 'Android Emulator',
      'appium:app': apkPath,
      'appium:appPackage': 'com.qualiadept.hapifyme',
      'appium:autoGrantPermissions': true,
      'appium:newCommandTimeout': 180,
      'appium:adbExecTimeout': 60_000,
      'appium:uiautomator2ServerInstallTimeout': 60_000,
      'appium:noReset': false,
    },
  ],
};
