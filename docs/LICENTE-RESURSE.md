# Resurse folosite și licențe

| Resursă | Unde | Licență | Observații |
|---|---|---|---|
| Identitatea Benuti Company (simbol, logo, variante) | `brand/`, `public/assets/brand/` | Creație originală pentru acest proiect | Surse SVG editabile în `brand/logo/`; generator în `tools/brand.mjs` |
| Camionul 3D și scena | `frontend/hero/`, `public/assets/js/hero-scene.js` | Creație originală (geometrie procedurală) | Nu folosește modele GLB sau texturi de la terți. Modelat după fotografia firmei cu un transport de grinzi metalice pe trailer extensibil; fără însemnele producătorului |
| Posterele eroului (AVIF / WebP) și imaginea Open Graph | `public/assets/img/` | Creație originală | Randate din aceeași scenă, cu același cadraj (`tools/render-poster.mjs`) |
| Fotografiile cu camioane și transporturi | `brand/foto-originale/`, `public/assets/img/work/` | Furnizate de Benuti Company (din site-ul vechi) | Am folosit numai fotografiile proprii ale firmei; imaginile de stoc, pictogramele de șablon și logoul vechi din arhiva primită nu au fost preluate |
| three.js 0.170 | inclus în `hero-scene.js` | MIT | © three.js authors |
| Barlow, Barlow Condensed | `public/assets/fonts/` | SIL Open Font License 1.1 | Găzduite local; licențele în `public/assets/fonts/OFL-*.txt` și `brand/fonts/` |
| Harta ilustrativă a Europei | `public/assets/img/map-europe.svg` | Domeniu public | Derivată din Natural Earth 1:110m (prin pachetul world-atlas); simplificată, fără rute |
| PHPMailer 6.9 | `vendor/phpmailer/` | LGPL 2.1 | Bibliotecă nemodificată |
| Lista țărilor | `app/content/countries.php` | Unicode License (CLDR) | Denumiri în română, italiană, engleză |
| Harta de pe pagina Contact (opțională) | încărcată la cerere | © contribuitorii OpenStreetMap, ODbL | Apare numai după configurarea adresei și numai la apăsarea butonului |

Unelte folosite doar la construire (nu sunt distribuite pe server): esbuild (MIT), sharp (Apache-2.0), d3-geo (ISC), topojson-client (ISC), Playwright (Apache-2.0).

Site-ul nu conține fotografii de stoc sau pictograme de la terți.
