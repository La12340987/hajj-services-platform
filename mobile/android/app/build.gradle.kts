import java.io.File
import java.io.FileInputStream
import java.util.Properties

plugins {
    id("com.android.application")
    id("kotlin-android")
    // The Flutter Gradle Plugin must be applied after the Android and Kotlin Gradle plugins.
    id("dev.flutter.flutter-gradle-plugin")
}

android {
    namespace = "com.hajjk.app.hajjk_mobile"
    compileSdk = flutter.compileSdkVersion
    ndkVersion = flutter.ndkVersion

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = JavaVersion.VERSION_17.toString()
    }

    defaultConfig {
        applicationId = "com.hajjk.app.hajjk_mobile"
        minSdk = flutter.minSdkVersion
        targetSdk = flutter.targetSdkVersion
        versionCode = flutter.versionCode
        versionName = flutter.versionName
    }

    val keystoreProperties = Properties()
    val keystorePropertiesFile = rootProject.file("key.properties")
    val isReleaseTaskRequested = gradle.startParameter.taskNames.any {
        it.contains("release", ignoreCase = true)
    }

    if (keystorePropertiesFile.exists()) {
        FileInputStream(keystorePropertiesFile).use { keystoreProperties.load(it) }
    } else if (isReleaseTaskRequested) {
        throw GradleException(
            "Missing android/key.properties. Production release builds require permanent release signing credentials."
        )
    }

    signingConfigs {
        create("release") {
            if (keystorePropertiesFile.exists()) {
                val storeFileProp = keystoreProperties.getProperty("storeFile")?.trim().orEmpty()
                val storePassProp = keystoreProperties.getProperty("storePassword")
                val keyAliasProp = keystoreProperties.getProperty("keyAlias")?.trim().orEmpty()
                val keyPassProp = keystoreProperties.getProperty("keyPassword")

                if (storeFileProp.isEmpty() ||
                    storePassProp.isNullOrEmpty() ||
                    keyAliasProp.isEmpty() ||
                    keyPassProp.isNullOrEmpty()
                ) {
                    throw GradleException(
                        "android/key.properties must define storeFile, storePassword, keyAlias, and keyPassword."
                    )
                }

                val candidateFile = File(storeFileProp).let {
                    if (it.isAbsolute) it else rootProject.file(storeFileProp)
                }
                if (!candidateFile.exists()) {
                    throw GradleException(
                        "Release keystore not found at: ${candidateFile.absolutePath}"
                    )
                }

                storeFile = candidateFile
                storePassword = storePassProp
                keyAlias = keyAliasProp
                keyPassword = keyPassProp
            }
        }
    }

    buildTypes {
        release {
            signingConfig = signingConfigs.getByName("release")
        }
    }
}

flutter {
    source = "../.."
}
