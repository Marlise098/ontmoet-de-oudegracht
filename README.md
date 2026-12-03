# ontmoet-de-oudegracht
Webapplicatie en CMS voor Het Utrechts Archief — M & A Studio

Interactieve webapplicatie voor de tentoonstelling **'Ontmoet de Oudegracht'** (maart 2027, 900 jaar Oudegracht).
Bezoekers varen mee met een film uit 1929, van de Gaardbrug tot het stadhuis. Op een kaart vaart een bootje mee,
en bij elke bijzondere plek verschijnen het verhaal en oude foto's uit de beeldbank van Het Utrechts Archief.
Medewerkers beheren alle inhoud zelf via een eenvoudig CMS.

## Wat zit erin?

**Bezoekers-app** (`/`): gemaakt voor een groot digibord met aanraakscherm, en werkt ook op een iPad en in de browser.

- De film uit 1929, met grote knoppen voor afspelen, pauzeren, 10 seconden terug of vooruit, vorige en volgende plek, en geluid aan/uit met volume.
- Een tijdlijn met genummerde **hotspots**. Tik erop om naar die plek te springen.
- Een **echte kaart van Utrecht** (PDOK, de kaartdienst van de overheid) waarop het bootje live met de film meevaart. Met één knop wissel je naar de **luchtfoto**. Je kunt in- en uitzoomen met knoppen, knijpen of scrollen, en de kaart verschuiven. De **minimap** laat zien welk stuk je bekijkt, en met **Volg de boot** blijft het bootje in beeld.
- Bij elke plek een tekst en **foto's uit het archief**. Tik op een foto om hem groot te bekijken en in te zoomen. Bij elke foto staan de maker, het catalogusnummer en de licentie.
- In beeld verschijnt **"Je vaart nu langs …"** zodra de boot bij een plek komt.
- **Zo ziet het er nu uit**: de plek van nu in Google Maps, van boven (satelliet) of om rond te kijken in 3D (Street View). Alles blijft binnen de app.
- Een **welkomstscherm (intro-popup)** met uitleg en een taalkeuze tussen **Nederlands en Engels**.
- Een **colofon** met het logo, informatie over HUA en de app, de makers en de bronnen.
- **Wachtstand voor het digibord**: zolang niemand het scherm aanraakt, speelt de film zonder geluid, vaart de boot mee en wisselen de plekken vanzelf. Zo is het scherm ook op afstand aantrekkelijk. Een tik opent het welkomstscherm. Na een tijd zonder aanraking gaat de app terug naar de wachtstand; hoe lang dat duurt, stel je in via het CMS.
- **Groot scherm**: op een 4K-digibord zonder schaling in Windows wordt alles evenredig groter, zodat het eruitziet als op Full HD. Lang vasthouden selecteert geen tekst en opent geen menu, en niets in de app opent een nieuw tabblad.
- **Toegankelijkheid**: de app werkt met het toetsenbord en met een schermlezer (labels en live-regio's), heeft een duidelijke focusrand en grote aanraakdoelen (minimaal 48–56 px), en houdt rekening met de instelling 'minder beweging'.

**CMS** (`/cms/`): gemaakt voor medewerkers zonder technische kennis.

- Plekken toevoegen, bewerken, verbergen en verwijderen. Het moment in de film kies je door de film af te spelen en op *Gebruik dit moment* te drukken. De plek kies je door op de kaart te tikken.
- Foto's toevoegen via upload of link, ze bewerken, hun volgorde wijzigen en ze verwijderen. Geüploade foto's worden automatisch verkleind.
- De route van de boot bijstellen: een moment in de film koppel je aan een plek op de kaart.
- Alle vaste teksten aanpassen in het NL en EN: welkomstscherm, colofon en titel.
- Gebruikers beheren met de rollen *beheerder* en *redacteur*.
- Een overzicht met wat er nog te doen is, een logboek van wijzigingen en een ingebouwde handleiding.
- **Beveiliging**:
  - wachtwoorden worden versleuteld opgeslagen (`password_hash`)
  - bescherming tegen CSRF
  - prepared statements tegen SQL-injectie
  - escaping tegen XSS
  - inloggen wordt geblokkeerd na 5 foute pogingen
  - bij de eerste keer inloggen moet je een eigen wachtwoord kiezen
  - de sessie verloopt na 2 uur zonder activiteit
  - geüploade bestanden worden gecontroleerd en er worden geen scripts uitgevoerd in de uploadmap

## Openen

De website werkt als een gewone map op `localhost`: open **http://localhost/** en klik op de map van de website.
De database maakt zichzelf aan en vult zichzelf de eerste keer automatisch (plekken, teksten, foto's).

### Met Docker (aanbevolen)

1. Start Docker Desktop.
2. Eenmalig, in de map van de repo: `docker compose up --build -d` (of dubbelklik op `start.bat`).
3. Open **http://localhost/** → klik op **oudegracht-app**.

De containers starten daarna vanzelf mee met Docker Desktop (zet in Docker Desktop *Settings → General →
Start Docker Desktop when you sign in* aan). Je hoeft dus niets meer te starten: gewoon `localhost` openen.

| Wat | Adres |
|---|---|
| Mappenoverzicht | http://localhost/ |
| Bezoekers-app | http://localhost/oudegracht-app/ |
| CMS | http://localhost/oudegracht-app/cms/ |
| phpMyAdmin | http://localhost:8081/ |

> **Poort 80 al bezet** door een andere container (foutmelding *port is already allocated*)?
> Kopieer `.env.example` naar `.env` en start opnieuw met `docker compose up -d`.
> De website staat dan op http://localhost:8080/.

> Had je de website al eens met een oudere versie in Docker gestart? Dubbelklik dan één keer op
> `reset-database.bat` (of `docker compose down -v` en weer `up`).

### In je eigen omgeving (XAMPP, Herd, eigen Docker-container)

Zet de map in de webroot van je eigen omgeving en open **http://localhost/** → klik op de map.
Vindt de website geen MySQL, dan gebruikt hij automatisch een **ingebouwde database** (SQLite in `src/data/`),
die zichzelf vult met alle startinhoud. Er hoeft dus niets ingesteld te worden.
Let op: elke omgeving heeft dan zijn eigen database.

### Met XAMPP

Zet (of clone) de repo in `C:\xampp\htdocs\oudegracht-app`, start Apache en MySQL in het XAMPP-controlepaneel
en open **http://localhost/** → **oudegracht-app**. De database `ontmoet` wordt automatisch aangemaakt
(standaard XAMPP-login: gebruiker `root`, geen wachtwoord). Andere databasegegevens? Kopieer
`src/app/config.local.example.php` naar `config.local.php` en vul ze in.

**Eerste keer inloggen in het CMS:** gebruikersnaam `beheer`, wachtwoord `Oudegracht900!`.
Daarna vraagt het CMS je meteen een eigen wachtwoord te kiezen.

### Zonder Docker of XAMPP (snel bekijken)

Alleen PHP 8.2+ nodig (bijv. via Herd), met een SQLite-testdatabase:

```bash
DB_DRIVER=sqlite DB_PATH=/tmp/oudegracht.sqlite APP_ENV=development php -S localhost:8000 -t src/public src/public/router.php
```

## Online zetten (hosting)

1. Upload **alle bestanden en mappen van de repository** (behalve `.git`) met FileZilla naar `public_html`
   (of `www`/`httpdocs`) van je hosting. Vergeet het verborgen bestand **`.htaccess`** niet
   (FileZilla: *Server → Verborgen bestanden tonen afdwingen*).
2. Klaar: de website staat op **https://jouwdomein.nl/** en het CMS op **https://jouwdomein.nl/cms/**.
   De `.htaccess` stuurt alles door naar `src/public`, zodat de code en de database-scripts niet bereikbaar zijn.
3. Database: zonder instellingen gebruikt de site de ingebouwde database (SQLite, in `src/data/`).
   Wil je MySQL van je hosting gebruiken? Kopieer `src/app/config.local.example.php` naar
   `config.local.php`, vul de gegevens in en upload hem. De tabellen worden automatisch aangemaakt.
4. Zorg dat de mappen `src/data` en `src/public/uploads` schrijfbaar zijn (rechten **755**, of 775 als dat niet werkt).
5. Log in op het CMS met `beheer` / `Oudegracht900!` en kies meteen een sterk eigen wachtwoord.

## Tests

```bash
php src/tests/sqlite-setup.php /tmp/og-test.sqlite
DB_DRIVER=sqlite DB_PATH=/tmp/og-test.sqlite php -S 127.0.0.1:8099 -t src/public src/public/router.php &
DB_DRIVER=sqlite DB_PATH=/tmp/og-test.sqlite php src/tests/run-tests.php http://127.0.0.1:8099
```

Er zijn 69 automatische tests: unit-tests, validatie, database en end-to-end tests van de app en het CMS.
Zie [docs/testrapport.md](docs/testrapport.md).

## Mappenstructuur

```
├── compose.yaml, Dockerfile, docker/   Docker-opzet (Apache + PHP 8.2, MariaDB, phpMyAdmin)
├── docs/                               Debriefing, planning, technisch ontwerp, testrapport, logboek
├── src/
│   ├── app/                            PHP-code (niet direct bereikbaar via de browser)
│   │   ├── bootstrap.php, config.php   Opstarten en configuratie (omgevingsvariabelen)
│   │   ├── Database.php                PDO-verbinding met prepared statements
│   │   ├── Repositories/               Data per tabel, inclusief validatie
│   │   ├── Services/                   Inloggen, CSRF, uploads, inhoud voor de app
│   │   ├── Cms/                        Controller en view-rendering van het CMS
│   │   └── views/                      HTML-templates (app en CMS)
│   ├── database/                       Schema en startinhoud (MySQL/MariaDB)
│   ├── public/                         Webroot
│   │   ├── index.php                   Bezoekers-app
│   │   ├── media/                      De film uit 1929 en het stilstaande beeld
│   │   ├── media.php                   Oud filmadres (blijft werken)
│   │   ├── api/content.php             JSON-API met alle inhoud
│   │   ├── cms/index.php               CMS
│   │   ├── assets/                     CSS, JavaScript, logo
│   │   └── uploads/                    Geüploade foto's
│   └── tests/                          Automatische tests
```

## Gebruikte technieken

PHP 8.2 zonder framework, MariaDB, HTML5 en CSS3 (grid, flexbox en custom properties), en vanilla JavaScript (ES2020).
De kaart is een echte kaart van Utrecht: Leaflet (lokaal meegeleverd) met de BRT Achtergrondkaart en de luchtfoto van PDOK, de kaartdienst van de overheid. Zonder internet tekent de app zelf een eenvoudige noodkaart, zodat de boot, de route en de plekken blijven werken.
Meer hierover staat in het [technisch ontwerp](docs/technisch-ontwerp.md).

## Bronnen

- Film en foto's: collectie en beeldbank van Het Utrechts Archief
- Teksten: 'Bronmateriaal en info' van Het Utrechts Archief (Ellen Blom)
- Kaart en luchtfoto: PDOK / Kadaster en Beeldmateriaal Nederland (CC BY 4.0)
- Loop van de gracht: © OpenStreetMap-bijdragers (ODbL)
- Kaartbibliotheek: Leaflet (BSD-2)
- Huisstijl: Huisstijlmanual Het Utrechts Archief
