module.exports = {
    extends: 'lighthouse:default',
    settings: {
      onlyAudits: [
        'first-contentful-paint',
        'largest-contentful-paint',
        'cumulative-layout-shift',
        'time-to-first-byte',
        'speed-index',
        'interactive',
        'total-blocking-time',
        'total-byte-weight',
        'uses-responsive-images'
      ],
      formFactor: 'desktop',
      screenEmulation: {
        mobile: false
      }
    }
  };
  