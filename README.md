# nro-web

PHP website for the Ngọc Rồng game community. The document root is this directory.

## Local setup

- PHP with `mysqli` and `curl`, plus MariaDB/MySQL.
- Configure database connection through `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME`. Local defaults are in `config.php`.
- Import your own database backup privately. Do not commit account records or production credentials.
- Run `payments.sql` to create the deposit tables. Payment setup is described in `PAYMENTS.md`.

Game binaries in `download/`, forum uploads in `images/forum/`, and local runtime files are excluded from this code repository. Supply those separately on a server if needed.
The download page expects `download/Nro2Launcher.exe`, `download/Nro2-Windows-20261206.zip`, `download/Nro2-Android-20261206.apk`, and `download/Nro2-iOS-unsigned-20261206.ipa` in the active document root. Copy them from the private release storage during deployment and verify each URL before switching the document root.

## Client updates

`updates.json` is the public version manifest. The Windows launcher in `launcher/` reads it from this repository over HTTPS, downloads the Windows ZIP from the VPS, verifies its SHA-256 hash, and installs a new version beside the previous one. Publish a new ZIP to the VPS and verify its download URL and hash before updating `windows.version`, `windows.url`, and `windows.sha256` in the manifest. Keep the previous ZIP available for existing installs.

Build the launcher with .NET 8 SDK: `dotnet restore launcher/Nro2DesktopLauncher.csproj --source https://api.nuget.org/v3/index.json`, then `dotnet publish launcher/Nro2DesktopLauncher.csproj -c Release -o launcher/publish --no-restore`.

The current Android APK does not contain an in-app updater. A future Unity Android build must check the manifest and request installation of a newer APK, which still requires the user's approval on Android. The current iOS IPA is unsigned; it cannot auto-update until a signed app is distributed through a supported iOS channel. Neither platform should be advertised as automatically updating yet.
