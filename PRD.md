# Tehtävälista – lisää tehtävä ja löydä se myöhemmin

> **Release:** first release · **Kind:** web app · **Owner:** karipajunen

## Problem

Työpajassa tarvitaan pieni käyttötapaus, jossa osallistuja voi kokeilla koko ketjua ensimmäisestä määrittelystä testattuun muutokseen. Tehtäväksi muistettava asia voi kadota, jos se jää vain mieleen, ja avoimien asioiden erottaminen valmiista vaatii käsin ylläpidettävää listaa.

## Evidence

- Työpajaan on sovittu yhden käyttäjän paikallinen tehtävälista. Osallistuja kokeilee sitä kolmella itse keksityllä tehtävällä.
- Oletus on, että yhden näkymän lista riittää tähän kokeiluun. Varmista se lisäämällä tehtävät ja etsimällä ne uudelleen sovelluksen käynnistyttyä.

## Why build it, and why now

Tehtävän lisääminen ja löytäminen on lyhyt ja toistettava käyttötapaus. Sen voi todentaa käsin ja automaattisella testillä työpajan aikana.

## Users and the job

- **Primary user:** työpajaan osallistuva kehittäjä omalla koneellaan.
- **Job:** kun mieleen tulee asia, joka pitää tehdä myöhemmin, kirjaan sen yhdellä lomakkeella ja löydän sen, kun palaan listaan.
- **Not for:** työryhmät, jotka jakavat tai osoittavat tehtäviä.

## The bet

- **Hypothesis:** osallistuja saa kirjattua kolme testitehtävää työpajan aikana ja löytää ne sovelluksen uudelleenkäynnistyksen jälkeen.
- **Signal:** pysyvästi tallennettujen testitehtävien määrä aluksi tyhjässä listassa.
- **Command:** `php artisan tasks:stats` tulostaa yhden rivin muodossa `Tallennetut tehtävät: N`. Tyhjä lista tuottaa arvon 0. Komento kuuluu vaiheeseen 1.
- **Threshold:** vähintään 3 tallennettua tehtävää, jotka näkyvät myös listassa uudelleenkäynnistyksen jälkeen.
- **Window:** työpajan neljä tuntia.
- **Wrong if:** työpajan lopussa tulos on alle 3, tai yksikin kirjattu testitehtävä katoaa uudelleenkäynnistyksessä.

## Outcome

- Osallistuja lisää tehtävän otsikolla ja näkee sen listassa.
- Osallistuja vaihtaa tehtävän tilaa ja rajaa näkymän valitsemaansa tilaan.

## Invariants

- Tehtävät tallennetaan paikallisesti ja käyttö tapahtuu omalla koneella.
- Listaan tallennetaan työpajassa vain itse keksittyjä testitehtäviä.
- Tallennusvirhe näytetään käyttäjälle ja syötetty otsikko säilyy korjattavaksi.

## Acceptance

- [ ] Lisää kolme erillistä tehtävää, käynnistä sovellus uudelleen ja varmista, että kaikki kolme näkyvät sekä listassa että lukumäärässä.
- [ ] Vaihda yhden tehtävän tila valmiiksi ja varmista, että Valmis-suodatin näyttää sen ja Tekemättä-suodatin näyttää kaksi muuta.

## Phases

### Phase 1 – Tehtävä talteen

- **Proves:** yksi oikea käyttötapaus toimii selaimesta pysyvään tallennukseen ja takaisin.
- **Outcome:** yhdellä sivulla voi lisätä tehtävän ja nähdä tallennetut tehtävät.
- **Acceptance:**
  - [ ] Käynnistä valmisteltu sovellus yhdellä komennolla ja avaa selaimessa lista, jossa on otsikkokenttä ja tallennuspainike.
  - [ ] Lähetä otsikko, näe tehtävä listalla ja varmista, että se näkyy yhä sovelluksen uudelleenkäynnistyksen jälkeen. Sivun uudelleenlataus säilyttää yhden kopion.
  - [ ] Pelkistä välilyönneistä koostuva otsikko näyttää virheen ja tallennettujen määrä pysyy ennallaan.
  - [ ] `php artisan tasks:stats` tulostaa sovitun rivin aluksi arvolla 0 ja yhden tallennuksen jälkeen arvolla 1.
  - [ ] Yksi komento ajaa kaikki testit, mukaan lukien tallennuksen, otsikon tarkistuksen ja laskurin. CI ajaa sen jokaiselle pull requestille.
- **Before Phase 2 is filed:** vaihe 1 on yhdistetty, CI on vihreä ja yksi tehtävä on lisätty ja löydetty paikallisesti uudelleenkäynnistyksen jälkeen.

### Phase 2 – Tila ja suodatus

- **Proves:** käyttäjä voi erottaa avoimen työn valmiista samalla listalla.
- **Outcome:** tehtävän tilaksi voi asettaa Tekemättä, Työn alla tai Valmis. Listan voi näyttää kokonaan tai rajata yhteen tilaan.
- **Acceptance:**
  - [ ] Uuden tehtävän tila on Tekemättä. Vaihda tilaksi Työn alla ja sitten Valmis. Sivun uudelleenlataus säilyttää viimeisimmän tilan.
  - [ ] Kun kolmella tehtävällä on eri tilat, jokainen tilasuodatin näyttää yhden vastaavan tehtävän ja Kaikki näyttää kolme.

## Non-goals

- Käyttäjätilit, tunnistautuminen ja tehtävien jakaminen.
- Tehtäväotsikoiden muokkaus ja tehtävien poisto.
- Määräajat, muistutukset ja integraatiot.

## Open questions

Ei avoimia tuotepäätöksiä ennen ensimmäistä vaihetta.
