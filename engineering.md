# Engineering

- Asenna projektin riippuvuudet ja alusta paikallinen ympäristö komennolla `composer run workshop:setup`. Komento säilyttää olemassa olevan sovellusavaimen ja SQLite-datan myös toisella ajolla.
- Käynnistä sovellus komennolla `php artisan serve --host=127.0.0.1 --port=8000`.
- Aja kaikki testit komennolla `php artisan test`. Vihreä CI on yhdistämisen ehto.
- Kuvaa tallennus, otsikon validointi ja mittari feature-testeillä. Lisää vaiheessa 2 testit tilan vaihdolle ja suodatukselle.
- Testit käyttävät SQLitea muistissa ja ajavat migraatiot testikannassa.
- Tulosta mittari komennolla `php artisan tasks:stats`. Tulostemuoto määritellään PRD:ssä.
- Virheellinen tai epäonnistunut tallennus antaa näkyvän palautteen ja säilyttää lomakkeeseen kirjoitetun otsikon. Onnistuneen tallennuksen jälkeen ohjaa listalle.
- Kun tilat otetaan käyttöön, palvelimen validointi ja käyttöliittymä käyttävät samaa tilamäärittelyä.
- Pidä jokaisessa pull requestissa yksi testattava muutos. Lisää riippuvuuksia, kun niiden hyöty on kuvattu pull requestissa.
