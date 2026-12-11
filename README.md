# Benuti Company — site de prezentare și panou CRM

Site public în română, italiană și engleză, cu formular de cerere de ofertă, plus panou de administrare / CRM la `/admin`. PHP 8.2+, MySQL / MariaDB, instalabil pe cPanel fără SSH.

| | |
|---|---|
| `app/` | aplicația (cod, șabloane, texte implicite, migrări) |
| `public/` | fișierele servite prin web (în arhivă devine `public_html/`) |
| `storage/` | configurare, jurnale, backupuri, documente private (în afara rădăcinii web) |
| `vendor/` | dependențe PHP de producție (PHPMailer) |
| `frontend/hero/` | sursa scenei 3D |
| `brand/` | kitul de identitate și ghidul |
| `tools/` | scripturi de construire |
| `docs/` | instalare, ghidul dispecerului, raportul de verificări, lista pentru proprietar, licențe |

## Construire

```bash
npm ci
```

```bash
npm run build
```

```bash
composer install --no-dev --optimize-autoloader
```

```bash
php tools/build-release.php
```

Rezultă `dist/benuti-company-X.Y.Z-install.zip` (instalare nouă) și `dist/benuti-company-X.Y.Z-update.zip` (actualizare semnată). Versiunea se stabilește în `app/version.php`.

Semnarea folosește cheia privată din `release-keys/` (ignorată de git, niciodată inclusă în arhive). O pereche nouă se generează cu `php tools/keygen.php` — atenție: instalările existente acceptă numai pachete semnate cu cheia a cărei parte publică este `app/update-public-key.pem`.

Documentație: [instalare](docs/INSTALARE.md) · [ghid dispecer](docs/GHID-DISPECER.md) · [raport de verificări](docs/RAPORT-VERIFICARI.md) · [de completat înainte de lansare](docs/DE-COMPLETAT-INAINTE-DE-LANSARE.md) · [licențe](docs/LICENTE-RESURSE.md) · [ghid de identitate](brand/GHID-IDENTITATE.md)
