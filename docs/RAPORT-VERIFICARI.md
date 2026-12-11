# Raport de verificări — versiunea 1.0.1

Data: 11.12.2026. Toate verificările de mai jos au fost rulate efectiv; unde ceva nu a putut fi verificat, scrie explicit.

## Mediul de test (nu este găzduirea finală)
- Simulare de cont cPanel: `~/benuti-app` + `~/public_html`, extrase din arhiva de instalare, servite de **Apache 2.4 + mod_php 8.3.6**, cu `.htaccess` activ, **MariaDB 10.11**, Linux, HTTP local (fără TLS).
- Browser: Chromium headless (Playwright), desktop 1280–1440 px și emulare telefon 390×844 cu atingere.
- E-mail: un server SMTP local de test care doar primește mesajele; niciun e-mail nu a plecat în internet.
- Redare grafică: software (fără placă video).

## Rezultate

| # | Verificare | Rezultat |
|---|---|---|
| 1 | Instalare de la zero din arhiva finală, pe bază de date goală; autentificare cu administratorul creat | **Trece.** Înainte de instalare site-ul răspunde 503 „în curs de configurare”; după instalare `install.php` răspunde 403. |
| 2 | Parolă greșită la baza de date în instalator | **Trece.** Mesaj clar (cod 1045); parola nu apare în pagină. |
| 3 | Instalare întreruptă (configurare salvată, fără blocare) | **Trece.** Instalatorul anunță reluarea; refuză să suprascrie baza de date existentă fără confirmare explicită; cu confirmare păstrează contul existent și se blochează. |
| 4 | Prima pagină pe desktop și telefon | **Trece.** Fără erori în consolă; titlul și butoanele apar înaintea scenei pe telefon; bara „Sună / Cere ofertă” nu acoperă formularul. |
| 5 | Fără WebGL, cu `prefers-reduced-motion`, fără JavaScript | **Trece.** Rămâne posterul cu același cadraj; cu reduce-motion pachetul 3D nici nu se descarcă; fără JavaScript formularul afișează ambele etape și se poate trimite. |
| 6 | Navigare RO / IT / EN cu pagină echivalentă | **Trece.** Ex.: `/ro/transport-italia` ↔ `/it/trasporto-italia` ↔ `/en/italy-road-freight`; `/` redirecționează după limba browserului. |
| 7 | Cerere România → Italia (telefon, din butonul paginii Italia, cu alegerea sensului) | **Trece.** `BEN-2026-0001`, salvată corect; valorile s-au păstrat la schimbarea paginii și la „Înapoi”. |
| 8 | Cerere Italia → România, în italiană | **Trece.** `BEN-2026-0002`; confirmare în italiană. |
| 9 | Cerere cu un singur canal de contact (doar e-mail; doar telefon) | **Trece.** Fără niciunul: mesaj care explică regula. E-mail invalid: mesaj precis în limba formularului. |
| 10 | Dublu clic pe trimitere și retrimiterea aceleiași cereri | **Trece.** O singură înregistrare, aceeași referință. |
| 11 | Mesaj simplu de contact | **Trece.** Apare în CRM cu tipul „Mesaj de contact”. |
| 12 | Validare pe server (trimitere directă, fără browser), jeton alterat, câmp-capcană, trimitere prea rapidă, limitare | **Trece.** 422 cu mesaje pe câmpuri și valori păstrate; a 6-a trimitere în 10 minute de la aceeași adresă este refuzată; codul HTML introdus în câmpuri este afișat ca text. |
| 13 | Link de confirmare modificat | **Trece.** Redirecționează la formular; referințele nu pot fi ghicite. |
| 14 | CRM: apariția cererilor, notiță, responsabil, dată de revenire, schimbări de stare | **Trece.** Nouă → În analiză → Ofertă trimisă; istoricul reține fiecare pas cu autor și oră. |
| 15 | Eroare SMTP | **Trece.** Cererea rămâne salvată, e-mailurile sunt marcate „Netrimis” cu motivul; după corectarea setărilor, „Retrimite” le trimite. Conținutul mesajelor (RO și IT, text + HTML) a fost verificat. |
| 16 | Parola SMTP | **Trece.** Stocată criptat, câmpul rămâne gol la reafișare, nu apare în HTML, în jurnale sau în tabelele de audit. |
| 17 | Certificări | **Trece.** Fișier cu extensie .pdf dar alt conținut: respins. Document privat: 404 public. Publicat: descărcabil, pagina intră în meniu și în sitemap. Cu dată de expirare depășită: retras automat (404), marcat „expirat” în panou; administratorul îl poate descărca în continuare. Directorul de stocare nu este accesibil prin web. |
| 18 | Rolul Dispecer | **Trece.** 403 la utilizatori, setări, e-mail, certificări, sistem, jurnal, conținut, export și la ștergere / creare de conturi prin cereri directe; poate lucra cu solicitările. Cerere fără jeton CSRF: respinsă. |
| 19 | Autentificare | **Trece.** Sesiunea se regenerează la autentificare; cookie HttpOnly, SameSite=Lax; blocare după 5 încercări greșite în 15 minute. |
| 20 | Export CSV | **Trece.** Respectă filtrele; celulele care încep cu `=`, `+`, `-`, `@` sunt neutralizate. |
| 21 | Backup și mod de mentenanță | **Trece.** Arhiva conține baza de date, documentele, configurarea; în mentenanță publicul primește 503, panoul rămâne accesibil. |
| 22 | Actualizare 1.0.0 → 1.0.1 (pachet de test cu o migrare și un fișier nou) | **Trece.** Solicitările, documentul încărcat și configurarea s-au păstrat; migrarea aplicată; backup automat creat. |
| 23 | Pachete respinse | **Trece.** Semnătură invalidă; fișier modificat după semnare; fișiere în afara manifestului (inclusiv `../../evil.php` și `storage/config.php`); aceeași versiune; fișier care nu este ZIP. |
| 24 | Actualizare cu migrare defectă (1.0.2 de test) | **Trece.** Revenire automată la 1.0.1; datele modificate de migrarea eșuată au fost restaurate din backup. |
| 25 | Antete și SEO | **Trece.** CSP, X-Frame-Options, nosniff, Referrer-Policy; `noindex` pe panou și instalator; titluri și descrieri unice, canonical, hreflang, sitemap, robots, Open Graph, date structurate Organization doar cu informații reale. Site-ul public nu setează cookie-uri. |
| 26 | Navigare cu tastatura | **Trece.** Link „Sari la conținut”, ordine logică, focus vizibil. |

Probleme găsite în timpul verificărilor și corectate: butonul din pagina Italia avea text portocaliu pe portocaliu; meniul de mobil nu ocupa toată lățimea pe prima pagină; un pachet de actualizare modificat era respins abia la aplicare (acum este respins la verificare); la editarea unei solicitări greutatea apărea ca „modificată” fără să fie.

## Performanță (Lighthouse 12.8, Chromium headless, server local)

| Pagină | Profil | Performanță | FCP | LCP | TBT | CLS | Transfer |
|---|---|---|---|---|---|---|---|
| Prima pagină | telefon (4G lent simulat, CPU ×4) | 96 | 2,0 s | 2,5 s | 0 ms | 0 | 237 KB |
| Cerere ofertă | telefon | 98 | 2,0 s | 2,1 s | 0 ms | 0 | 193 KB |
| Prima pagină | desktop | 100 | 0,4 s | 0,5 s | 0 ms | 0,002 | 249 KB |
| Cerere ofertă | desktop | 100 | 0,4 s | 0,4 s | 0 ms | 0,001 | 193 KB |

Accesibilitate, bune practici și SEO: 100 pe toate cele patru.

**Cum trebuie citite aceste valori**
- Serverul era local: timpul de rețea real al găzduirii nu este inclus.
- Mediul de test nu are placă video. În aceste condiții site-ul păstrează corect posterul, deci cifrele de mai sus sunt **pentru varianta cu poster**.
- Cu scena 3D forțată pe redare software, aceeași pagină a obținut 66 (telefon) și 70 (desktop), cu timp de blocare de 17 s, respectiv 5 s. De aceea site-ul detectează acum redarea software și dispozitivele slabe (sub 4 nuclee, sub 4 GB memorie, economisire de date, 2G) și rămâne pe poster.
- Scena 3D (140 KB comprimat) se încarcă numai după afișarea paginii și se oprește când nu este vizibilă.

**Actualizare după integrarea textelor și fotografiilor firmei** (secțiunea de servicii pe prima pagină, misiunea și galeria pe pagina Companie): prima pagină, telefon — performanță 96, LCP 2,4 s, CLS 0, transfer total 602 KB (fotografiile se încarcă doar când ajung în zona vizibilă); accesibilitate, bune practici și SEO 100. Paginile RO / IT / EN se încarcă fără erori.

**Versiunea 1.0.1**: pachetul de actualizare (sub 2 MB, ca să încapă în limita obișnuită de încărcare) a fost aplicat din panou peste o instalare 1.0.0 cu limita de 2 MB: actualizare încheiată, cont și date păstrate, conținutul nou vizibil.

## Ce NU a putut fi verificat aici și trebuie validat pe găzduirea finală
1. **Scena 3D pe plăci video reale.** A fost verificată funcțional doar cu redare software (pornire, intrarea camionului, dezvăluirea numelui la derulare, potrivirea cu posterul). Fluiditatea și consumul pe telefoane și laptopuri reale trebuie verificate. Modelul a fost refăcut ulterior după fotografia firmei (cap tractor roșu, trailer extensibil cu grinzi metalice); posterele au fost regenerate din același model. La derulare completă pe desktop cabina este parțial tăiată în stânga, intenționat, pentru a aduce trailerul în cadru.
2. **HTTPS.** Testele au rulat pe HTTP. Cookie-ul de sesiune primește automat atributul Secure sub HTTPS, iar panoul avertizează dacă este folosit fără criptare; de confirmat după activarea certificatului.
3. **SMTP real** (cPanel sau alt furnizor), livrarea în inbox, SPF/DKIM.
4. **cPanel propriu-zis**: extragerea din File Manager, permisiunile contului, limitele PHP (`upload_max_filesize` ≥ 2 MB pentru pachetul de actualizare, `max_execution_time`), LiteSpeed în loc de Apache, dacă este cazul. Compatibilitatea cu PHP 8.2 este declarată și verificată sintactic, dar rularea s-a făcut pe PHP 8.3.
5. **MySQL** (testele au folosit MariaDB).
6. **Dispozitive și browsere reale** (Safari pe iPhone, Chrome pe Android, Firefox), cititoare de ecran.
7. **Traducerile**: textele în italiană și engleză sunt scrise natural, dar merită recitite de un vorbitor nativ.
8. **Conformitatea juridică** a politicii de confidențialitate.
