# nro-web

PHP website for the Ngọc Rồng game community. The document root is this directory.

## Local setup

- PHP with `mysqli` and `curl`, plus MariaDB/MySQL.
- Configure database connection through `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME`. Local defaults are in `config.php`.
- Import your own database backup privately. Do not commit account records or production credentials.
- Run `payments.sql` to create the deposit tables. Payment setup is described in `PAYMENTS.md`.

Game binaries in `download/`, forum uploads in `images/forum/`, and local runtime files are excluded from this code repository. Supply those separately on a server if needed.
The download page expects `download/Nro2-Windows-20261206.zip`, `download/Nro2-Android-20261206.apk`, and `download/Nro2-iOS-unsigned-20261206.ipa` in the active document root. Copy them from the private release storage during deployment and verify each URL before switching the document root.
