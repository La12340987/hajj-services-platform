# Hajjk Mobile (حَجّك)

Hajjk Mobile client built with Flutter, connecting to the canonical PHP/MariaDB backend platform.

---

## Local Development Setup

The project uses an automatic, portable local development API configuration. Any developer or teammate can clone and run the application against their local XAMPP backend with zero manual IP editing and zero code changes.

### First-Time Prerequisites

1. **Start XAMPP**: Ensure both **Apache** and **MySQL** are running in the XAMPP Control Panel.
2. **Verify Backend**: Ensure the Hajjk backend is placed at `c:\xampp\htdocs\hajj-services-platform` and the database is migrated and accessible.
3. **Network Connection**: Connect both your development PC and your physical Android phone to the **same Wi-Fi / LAN network**.
4. **Enable USB Debugging**: On your Android phone, enable **Developer Options** and turn on **USB Debugging**. Connect the phone to your PC via USB and accept the debugging prompt on your phone screen.

### Running on Android

From the `mobile/` directory in PowerShell, execute:

```powershell
.\scripts\run_android.ps1
```

Or target a specific device ID if multiple devices are connected:

```powershell
.\scripts\run_android.ps1 -DeviceId <device-id>
```

#### How It Works:
- The script automatically detects your PC's active physical LAN IPv4 address (ignoring loopback, VirtualBox, and virtual adapters).
- Verifies backend connectivity by pinging the `/api/v1/health` endpoint.
- Automatically generates the local `env/dev.local.json` file (ignored in git).
- Compiles and runs Flutter with `--dart-define-from-file=env/dev.local.json`.
- If your PC's LAN IP changes (e.g. switching Wi-Fi networks or moving to a different office), simply run `.\scripts\run_android.ps1` again. No Flutter source files require editing.

---

## Architecture & Production Separation

- **Canonical Configuration**: Flutter source code reads `HAJJK_API_BASE_URL` exclusively via `ApiConfig.baseUrl` backed by `String.fromEnvironment('HAJJK_API_BASE_URL')`.
- **Zero Hardcoded IPs**: No developer-specific physical-device IP addresses exist in source control or Git-tracked Dart files.
- **Safe Emulator Fallback**: When running without an environment file (e.g., in a default emulator), `ApiConfig` safely defaults to `http://10.0.2.2/hajj-services-platform/api/v1`.
- **Production Separation**: The automatic LAN script and `env/dev.local.json` are **DEVELOPMENT-ONLY**. In production releases, the canonical HTTPS API base URL will be supplied through standard CI/CD build environments via `--dart-define=HAJJK_API_BASE_URL=https://api.hajjk.sa/v1`.
