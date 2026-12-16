package id.ac.unp.unipath

import android.content.Intent
import android.net.Uri
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.embedding.android.FlutterActivity
import io.flutter.plugin.common.MethodChannel

class MainActivity : FlutterActivity() {
    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "id.ac.unp.unipath/install")
            .setMethodCallHandler { call, result ->
                if (call.method != "isFreshInstall") {
                    result.notImplemented()
                } else {
                    @Suppress("DEPRECATION")
                    val info = packageManager.getPackageInfo(packageName, 0)
                    result.success(info.firstInstallTime > 0L && info.firstInstallTime == info.lastUpdateTime)
                }
            }

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "id.ac.unp.unipath/external_links")
            .setMethodCallHandler { call, result ->
                if (call.method != "openUrl") {
                    result.notImplemented()
                    return@setMethodCallHandler
                }

                val value = call.arguments as? String
                val uri = value?.let { Uri.parse(it) }
                if (uri == null || uri.host.isNullOrBlank() || uri.scheme !in listOf("http", "https")) {
                    result.error("INVALID_URL", "Tautan tidak valid.", null)
                    return@setMethodCallHandler
                }

                try {
                    startActivity(Intent(Intent.ACTION_VIEW, uri))
                    result.success(null)
                } catch (_: Exception) {
                    result.error("NO_HANDLER", "Tidak ada aplikasi untuk membuka tautan.", null)
                }
            }
    }
}
