# Architecture

## Stack

- Laravel 13 ja PHP 8.5 vastaavat työpajan Mac-ympäristöä. Composer asentaa riippuvuudet lukitustiedostosta.
- Blade renderöi lomakkeen ja listan palvelimella. SQLite säilyttää tehtävät.
- PHPUnit ajaa Laravelin feature- ja yksikkötestit.

## How it runs

- Asennus puhtaaseen työkopioon: `composer run workshop:setup`. Se asentaa riippuvuudet, luo tarvittaessa paikallisen ympäristötiedoston, sovellusavaimen ja SQLite-tiedoston sekä ajaa migraatiot. Komennon voi ajaa uudelleen.
- Käynnistys ja kehitys: `php artisan serve --host=127.0.0.1 --port=8000`.
- Terveystarkistus: `GET /up` palauttaa HTTP 200, kun Laravel käynnistyy.
- Kaikki testit: `php artisan test`. CI ajaa saman komennon.
- Mittaus: `php artisan tasks:stats`. Vaihe 1 toteuttaa komennon.

## Shape

- Selain lähettää lomakkeen Laravelin web-reitille. Palvelin validoi otsikon ja tallentaa sen Eloquentilla.
- Onnistunut POST ohjaa takaisin GET-listaan, jotta selain voi päivittää näkymän lähettämättä lomaketta uudelleen.
- Tehtävät tallentuvat oletuksena tiedostoon `database/database.sqlite`. Migraatiot ovat versionhallinnassa.
- Laravel tallentaa istunnot hakemistoon `storage/framework/sessions`, jotta lomakkeen syöte ja virhepalaute säilyvät myös SQLite-virheissä. Listan lukuvirheestä kerrotaan samalla sivulla.
- Kun Laravel hylkää vanhentuneen tehtävälomakkeen, selain palaa lomakkeelle, jossa on ajantasainen CSRF-tunniste. Otsikko säilyy ja käyttäjä voi yrittää tallennusta uudelleen.

## Data

- Tehtävällä on otsikko. Tilakenttä otetaan käyttöön vaiheessa 2 ja olemassa oleville tehtäville annetaan oletustila Tekemättä.
- Mittari laskee SQLiteen tallennetut tehtävät. Testit käyttävät erillistä muistissa olevaa tietokantaa.

## Boundaries

- Paikallinen web-palvelin kuuntelee osoitteessa `127.0.0.1`. Laravelin CSRF-suojaus on käytössä lomakkeissa.
- Asennus ja testit toimivat ilman ulkoisten palvelujen API-avaimia. Projektin ulkopuoliset yhteydet rajoittuvat riippuvuuksien asentamiseen.
- `.env`, SQLite-tietokantatiedostot ja asennetut riippuvuudet pidetään versionhallinnan ulkopuolella.
