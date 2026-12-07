plugins {
    id("com.android.application")
}

// Release signing is opt-in so F-Droid (and anyone without the key) can still
// build an unsigned release APK. See `just release`.
val releaseKeystore: String? = System.getenv("FONZIE_KEYSTORE")

android {
    namespace = "com.adammonsen.fonzie"
    compileSdk = 36
    buildToolsVersion = "36.0.0"
    defaultConfig {
        applicationId = "com.adammonsen.fonzie"
        minSdk = 36
        targetSdk = 36
        versionCode = 1
        versionName = "0.0.3"
    }
    // A blob encrypted for Google Play that F-Droid rejects.
    dependenciesInfo {
        includeInApk = false
        includeInBundle = false
    }
    if (releaseKeystore != null) {
        signingConfigs {
            create("release") {
                storeFile = file(releaseKeystore)
                storePassword = System.getenv("FONZIE_KEYSTORE_PASSWORD")
                keyAlias = "fonzie"
                keyPassword = System.getenv("FONZIE_KEYSTORE_PASSWORD")
            }
        }
        buildTypes {
            getByName("release") {
                signingConfig = signingConfigs.getByName("release")
            }
        }
    }
}

dependencies {
    testImplementation("junit:junit:4.13.2")
    // Android has org.json built in; plain JVM unit tests need their own copy.
    testImplementation("org.json:json:20260814")
}
