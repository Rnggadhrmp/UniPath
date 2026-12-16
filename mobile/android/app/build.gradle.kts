import java.net.URI
import java.util.Base64
import java.util.Properties

plugins {
    id("com.android.application")
    // The Flutter Gradle Plugin must be applied after the Android and Kotlin Gradle plugins.
    id("dev.flutter.flutter-gradle-plugin")
}

val releaseSigningProperties = Properties()
val releaseSigningFile = rootProject.file("key.properties")
if (releaseSigningFile.isFile) {
    releaseSigningFile.inputStream().use { releaseSigningProperties.load(it) }
}
val releaseStoreFile = releaseSigningProperties.getProperty("storeFile")
    ?.takeIf { it.isNotBlank() }
    ?.let { rootProject.file(it) }
val releaseKeyAlias = releaseSigningProperties.getProperty("keyAlias")

android {
    namespace = "id.ac.unp.unipath"
    compileSdk = flutter.compileSdkVersion
    ndkVersion = flutter.ndkVersion

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    defaultConfig {
        // TODO: Specify your own unique Application ID (https://developer.android.com/studio/build/application-id.html).
        applicationId = "id.ac.unp.unipath"
        // You can update the following values to match your application needs.
        // For more information, see: https://flutter.dev/to/review-gradle-config.
        minSdk = flutter.minSdkVersion
        targetSdk = flutter.targetSdkVersion
        // Uses the version code from pubspec.yaml. When using split APKs, 1000 * ABI_VERSION
        // is added automatically by Flutter. (https://developer.android.com/studio/build/configure-apk-splits#configure-APK-versions)
        // You can force using the value of versionCode by specifying the `-P force-version-code-ignoring-abi=true`
        // flag during build.
        versionCode = flutter.versionCode
        versionName = flutter.versionName
    }

    flavorDimensions += "app"
    productFlavors {
        create("standard") {
            dimension = "app"
        }
        create("pilot") {
            dimension = "app"
            applicationIdSuffix = ".pilot"
        }
    }

    signingConfigs {
        create("release") {
            storeFile = releaseStoreFile
            storePassword = releaseSigningProperties.getProperty("storePassword")
            keyAlias = releaseKeyAlias
            keyPassword = releaseSigningProperties.getProperty("keyPassword")
        }
    }

    buildTypes {
        release {
            signingConfig = signingConfigs.getByName("release")
        }
    }
}

fun readReleaseDefines(encodedDefines: String): List<Pair<String, String>> {
    // Flutter passes --dart-define values as comma-separated Base64 entries.
    return encodedDefines.split(',').filter { it.isNotEmpty() }.map { entry ->
        val define = try {
            String(Base64.getDecoder().decode(entry), Charsets.UTF_8)
        } catch (_: IllegalArgumentException) {
            throw GradleException("Parameter dart-define untuk rilis tidak valid.")
        }
        define.substringBefore('=') to define.substringAfter('=', "")
    }
}

fun validateStandardReleaseEndpoint(defines: List<Pair<String, String>>) {
    val endpoint = defines.singleOrNull { it.first == "API_BASE_URL" }?.second.orEmpty()
    val uri = runCatching { URI(endpoint) }.getOrNull()
    val host = uri?.host?.lowercase()?.trimEnd('.').orEmpty()
    if (uri?.scheme != "https" || host.isEmpty() || uri.rawUserInfo != null ||
        uri.rawQuery != null || uri.rawFragment != null ||
        !uri.path.trimEnd('/').endsWith("/api/v1") ||
        host == "localhost" || host.endsWith(".localhost") || host.endsWith(".test") ||
        host == "[::1]" || host == "0.0.0.0" || host == "10.0.2.2" || host.startsWith("127.")
    ) {
        throw GradleException(
            "Standard release memerlukan satu API_BASE_URL HTTPS yang dapat dijangkau perangkat, " +
                "berakhiran /api/v1, tanpa kredensial, kueri, atau fragmen.",
        )
    }
}

val releaseDartDefines = providers.gradleProperty("dart-defines").orElse("")
val flutterTarget = providers.gradleProperty("target").orElse("lib/main.dart")
tasks.configureEach {
    val isStandardRelease = name == "preStandardReleaseBuild"
    if (isStandardRelease || name == "prePilotReleaseBuild") {
        doFirst {
            val target = if (isStandardRelease) "lib/main.dart" else "lib/pilot_main.dart"
            val flutterRoot = rootProject.projectDir.parentFile
            if (flutterRoot.resolve(flutterTarget.get()).canonicalFile != flutterRoot.resolve(target).canonicalFile) {
                throw GradleException("Rilis flavor ini harus dibangun dengan -t $target.")
            }
            val defines = readReleaseDefines(releaseDartDefines.get())
            if (defines.any { (name, value) ->
                    name in listOf("UNIPATH_EXHIBITION", "UNIPATH_EXHIBITION_USB") && value != "false"
                }) {
                throw GradleException("Mode Pameran dan USB hanya tersedia pada build debug.")
            }
            if (isStandardRelease) {
                validateStandardReleaseEndpoint(defines)
            }
            if (releaseStoreFile?.isFile != true || releaseKeyAlias.isNullOrBlank() ||
                listOf("storePassword", "keyPassword").any {
                    releaseSigningProperties.getProperty(it).isNullOrBlank()
                }
            ) {
                throw GradleException("Rilis memerlukan konfigurasi penandatanganan resmi di android/key.properties.")
            }
            if (releaseKeyAlias.equals("androiddebugkey", ignoreCase = true) ||
                releaseStoreFile.name.equals("debug.keystore", ignoreCase = true)
            ) {
                throw GradleException("Kunci debug Android tidak boleh digunakan untuk rilis.")
            }
        }
    }
}

kotlin {
    compilerOptions {
        jvmTarget = org.jetbrains.kotlin.gradle.dsl.JvmTarget.JVM_17
    }
}

flutter {
    source = "../.."
}
