# Tehtävälista

Yhden käyttäjän paikallinen Laravel-tehtävälista työpajaan.

- Tavoite ja hyväksyntäehdot löytyvät tiedostosta `PRD.md`.
- Tuotteen rajaus löytyy tiedostosta `direction.md`.
- Rakenne ja tietokanta kuvataan tiedostossa `architecture.md`.
- Muutosten ja testien käytännöt kuvataan tiedostossa `engineering.md`.

Asenna `composer run workshop:setup` ja käynnistä `php artisan serve --host=127.0.0.1 --port=8000`.
Aja `php artisan test` ennen pull requestia. Mittaa tulos komennolla `php artisan tasks:stats`, kun vaihe 1 on toteutettu.
