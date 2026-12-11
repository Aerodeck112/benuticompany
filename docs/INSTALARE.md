BENUTI COMPANY — INSTALARE, SMTP, BACKUP, ACTUALIZARE
=====================================================

Cerințe: găzduire cPanel cu PHP 8.2 sau mai nou, MySQL 5.7+ / MariaDB 10.4+,
extensiile PHP pdo_mysql, openssl, mbstring, json, fileinfo, zip, ctype.
Nu este nevoie de SSH, Composer, npm sau Node: arhiva conține tot.

1. INSTALARE
------------
Arhiva benuti-company-X.Y.Z-install.zip conține două directoare:
  benuti-app/    aplicația, configurarea, jurnalele, backupurile, documentele private
  public_html/   singurele fișiere servite prin web

A. Domeniul principal al contului (rădăcina web este ~/public_html)
  1. cPanel → MySQL Databases: creați o bază de date și un utilizator cu o parolă
     puternică; adăugați utilizatorul la baza de date cu ALL PRIVILEGES.
  2. cPanel → File Manager: încărcați arhiva în directorul home al contului
     (/home/UTILIZATOR, cu un nivel mai sus de public_html) și folosiți Extract.
     Rezultă /home/UTILIZATOR/benuti-app și conținutul din /home/UTILIZATOR/public_html.
     Dacă public_html conține deja un site, salvați-l și goliți-l înainte.
  3. cPanel → MultiPHP Manager: alegeți PHP 8.2 sau mai nou pentru domeniu.
  4. Activați certificatul SSL (AutoSSL / Let's Encrypt) pentru domeniu.
  5. Deschideți https://www.benuticompany.ro/install.php și urmați pașii:
     verificarea mediului → datele bazei de date → primul cont de administrator
     (parolă de cel puțin 12 caractere, aleasă de dvs.; nu există parole implicite).
  6. La final instalatorul se blochează singur și vă trimite la /admin/login.
     Puteți șterge public_html/install.php (opțional; este oricum blocat).

B. Domeniu suplimentar / subdomeniu cu rădăcină web configurabilă
  Varianta recomandată: extrageți arhiva într-un director propriu, de exemplu
  /home/UTILIZATOR/benuti/, apoi în cPanel → Domains setați Document Root la
  /home/UTILIZATOR/benuti/public_html. Restul pașilor sunt identici.

C. Directorul public are alt nume sau benuti-app stă în altă parte
  Copiați conținutul din public_html/ în directorul public al domeniului și creați
  acolo fișierul app-path.php cu o singură linie:
      <?php return '/home/UTILIZATOR/benuti-app';
  Fișierul nu poate fi citit prin web și nu este atins de actualizări.

Reguli de siguranță
  - benuti-app/ nu se pune NICIODATĂ în interiorul directorului public.
    (Dacă ajunge totuși acolo, fișierele .htaccess incluse refuză accesul, dar
    separarea fizică rămâne regula.)
  - Configurarea este în benuti-app/storage/config.php (permisiuni 0600).
  - Instalare întreruptă: redeschideți /install.php; instalatorul reia de unde a rămas.
  - Instalatorul nu suprascrie o instalare existentă. Dacă baza de date conține
    deja date Benuti Company, trebuie să confirmați explicit păstrarea lor.
  - Reinstalare de la zero: ștergeți benuti-app/storage/config.php și
    benuti-app/storage/installed.lock, apoi folosiți o bază de date goală.

2. E-MAIL (SMTP)
----------------
  1. cPanel → Email Accounts: creați office@benuticompany.ro (dacă nu există).
  2. Panou → Setări → E-mail: gazda (de regulă mail.benuticompany.ro), portul 465
     cu SSL sau 587 cu STARTTLS, utilizatorul (adresa completă) și parola căsuței.
  3. Salvați, apoi „Trimite mesajul de test”.
  Parola SMTP este stocată criptat, nu este afișată în pagini și nu apare în jurnale.
  Pentru a o schimba introduceți una nouă; câmpul gol păstrează parola existentă.
  Dacă trimiterea eșuează, cererile rămân salvate în CRM, iar starea fiecărui e-mail
  se vede în fișa solicitării, unde există butonul „Retrimite”.
  Pentru livrare corectă configurați în cPanel → Email Deliverability: SPF și DKIM.

3. BACKUP
---------
  Panou → Sistem → „Creează backup acum”. Arhiva conține baza de date, documentele
  încărcate, imaginile de identitate și config.php. Descărcați-o și păstrați-o în
  afara serverului (conține date de acces). Recomandat: săptămânal și înaintea
  oricărei actualizări (actualizarea face oricum un backup automat, cu tot cu cod).

  Restaurare manuală (dacă panoul nu mai este accesibil):
  1. Dezarhivați backupul pe calculator.
  2. cPanel → phpMyAdmin → baza de date → Import → database.sql.
  3. Copiați private/ în benuti-app/storage/private/ și uploads/ în public_html/uploads/.
  4. Dacă lipsește, puneți config.php în benuti-app/storage/.
  5. Backupurile făcute automat înaintea unei actualizări conțin și directorul code/
     (benuti-app/app, benuti-app/vendor, public_html): copiați-le la loc.

4. ACTUALIZARE
--------------
  Actualizările se livrează ca fișier benuti-company-X.Y.Z-update.zip, semnat digital.
  1. Panou → Sistem → Actualizare → alegeți fișierul → „Încarcă și verifică”.
     Se verifică semnătura emitentului, versiunea, compatibilitatea PHP și fiecare
     fișier din arhivă. Un pachet modificat sau din altă sursă este respins.
  2. „Aplică actualizarea”. Automat: mod de mentenanță → backup complet → înlocuirea
     codului → migrarea bazei de date → ieșirea din mentenanță.
  Configurarea, solicitările din CRM și documentele încărcate nu sunt atinse.
  Doar administratorii pot face actualizări.

  Dacă ceva nu merge
  - Eroare la migrare sau la copierea fișierelor: sistemul revine singur la versiunea
    anterioară și restaurează baza de date din backupul făcut la pasul 2.
  - Pagina s-a întrerupt (timeout): intrați din nou în Panou → Sistem și folosiți
    „Finalizează actualizarea”.
  - Site-ul rămâne în mentenanță și panoul nu răspunde: ștergeți fișierul
    benuti-app/storage/maintenance.flag, apoi restaurați manual din ultimul backup
    „inainte-de-X.Y.Z” aflat în benuti-app/storage/backups/ (secțiunea 3).

  Cheia privată cu care se semnează pachetele NU se află în arhivele distribuite și
  nu se încarcă pe server. Pe server există doar cheia publică de verificare.

5. ÎNTREȚINERE
--------------
  - Jurnal de erori: benuti-app/storage/logs/ (nu conține parole).
  - Jurnalul autentificărilor și al modificărilor: Panou → Jurnal.
  - Utilizatori și roluri: Panou → Utilizatori (Administrator / Dispecer).
  - Parolă uitată: „Am uitat parola” din pagina de autentificare (necesită SMTP funcțional).
