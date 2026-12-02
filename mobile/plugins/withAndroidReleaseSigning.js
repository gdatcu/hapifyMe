const { withAppBuildGradle } = require('expo/config-plugins');

const RELEASE_SIGNING_BLOCK = `        release {
            def storeFilePath = System.getenv("HAPIFYME_UPLOAD_STORE_FILE") ?: (project.hasProperty("HAPIFYME_UPLOAD_STORE_FILE") ? project.property("HAPIFYME_UPLOAD_STORE_FILE") : null)
            def storePasswordVal = System.getenv("HAPIFYME_UPLOAD_STORE_PASSWORD") ?: (project.hasProperty("HAPIFYME_UPLOAD_STORE_PASSWORD") ? project.property("HAPIFYME_UPLOAD_STORE_PASSWORD") : null)
            def keyAliasVal = System.getenv("HAPIFYME_UPLOAD_KEY_ALIAS") ?: (project.hasProperty("HAPIFYME_UPLOAD_KEY_ALIAS") ? project.property("HAPIFYME_UPLOAD_KEY_ALIAS") : null)
            def keyPasswordVal = System.getenv("HAPIFYME_UPLOAD_KEY_PASSWORD") ?: (project.hasProperty("HAPIFYME_UPLOAD_KEY_PASSWORD") ? project.property("HAPIFYME_UPLOAD_KEY_PASSWORD") : null)
            if (storeFilePath && file(storeFilePath).exists()) {
                storeFile file(storeFilePath)
                storePassword storePasswordVal
                keyAlias keyAliasVal
                keyPassword keyPasswordVal
            }
        }`;

/**
 * Expo Config Plugin that injects reproducible environment-driven Android release
 * signing into android/app/build.gradle during `expo prebuild`.
 *
 * When HAPIFYME_UPLOAD_STORE_FILE (and matching credentials) are provided via
 * environment variables or gradle.properties, release builds are signed with
 * the production upload keystore. Otherwise, release builds gracefully fall
 * back to the debug keystore so standalone APKs can still be built and tested.
 */
module.exports = function withAndroidReleaseSigning(config) {
  return withAppBuildGradle(config, (cfg) => {
    let contents = cfg.modResults.contents;

    // 1. Add release signingConfig block right after debug signingConfig if missing
    if (!contents.includes('HAPIFYME_UPLOAD_STORE_FILE')) {
      const signingConfigsAnchor = /(signingConfigs\s*\{[\s\S]*?debug\s*\{[\s\S]*?\}\s*\n)/;
      if (signingConfigsAnchor.test(contents)) {
        contents = contents.replace(signingConfigsAnchor, `$1${RELEASE_SIGNING_BLOCK}\n`);
      }
    }

    // 2. Point buildTypes.release to signingConfigs.release when keystore exists, else debug
    const releaseSigningLine =
      /(\bbuildTypes\s*\{[\s\S]*?\brelease\s*\{[\s\S]*?)signingConfig\s+signingConfigs\.debug/;
    if (releaseSigningLine.test(contents)) {
      contents = contents.replace(
        releaseSigningLine,
        `$1signingConfig (signingConfigs.release.storeFile != null ? signingConfigs.release : signingConfigs.debug)`
      );
    }

    cfg.modResults.contents = contents;
    return cfg;
  });
};
