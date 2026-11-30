plugins {
    id("com.android.application")
}

android {
    namespace = "com.adammonsen.fonzie"
    compileSdk = 36
    buildToolsVersion = "36.0.0"
    defaultConfig {
        applicationId = "com.adammonsen.fonzie"
        minSdk = 36
        targetSdk = 36
        versionCode = 1
        versionName = "1.0.0"
    }
}

dependencies {
    testImplementation("junit:junit:4.13.2")
    // Android has org.json built in; plain JVM unit tests need their own copy.
    testImplementation("org.json:json:20260814")
}
