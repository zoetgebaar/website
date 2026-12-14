# Handleiding voor het team van Zoet Gebaar

Voor Aylien, Shaunie en Aelis. Zo werken jullie met de website op zoetgebaar.be.

## 1. Waar vind ik de bestellingen?

Elke bestelling en elke aanvraag van een bedrijf komt binnen als mail in de mailbox **info@zoetgebaar.be**.

- Inloggen kan via de webmail op https://mail.zoetgebaar.be. Je kunt de mailbox ook toevoegen in Outlook, Apple Mail of Gmail.
- Elke bestelling heeft een eigen **referentie**, zoals `ZG-261214-A1B2`. Een aanvraag van een bedrijf begint met `ZGB-`. De referentie staat in het onderwerp van de mail. Zoek je een bestelling terug? Zoek dan op de referentie of op de naam van de klant.
- Klik je op **Beantwoorden**, dan gaat je antwoord rechtstreeks naar de klant.
- Willen jullie de bestellingen ook in jullie eigen mailbox krijgen? Laat Rune weten naar welke adressen ze ook moeten. Hij stelt dat één keer in.

## 2. Wat krijgt de klant?

Na het versturen krijgt de klant meteen een **automatische bevestiging** per mail. Daarin staan:

- de referentie;
- de bestelde doosjes en het totaal;
- de tekst voor het kaartje.

In die mail staat ook dat jullie nog contact opnemen om het afhalen en betalen af te spreken. Antwoord dus altijd nog zelf op elke bestelling.

Een bedrijf krijgt na het versturen van een aanvraag ook een automatische ontvangstbevestiging.

## 3. De agenda aanpassen

De agenda op de startpagina (onder "Waar vind je ons?") toont alleen de komende verkoopmomenten. Momenten die voorbij zijn, verdwijnen vanzelf. Zijn er meer dan drie, dan zie je er drie en een vervaagd vierde met een pijltje erop. Met dat pijltje klap je de rest open of dicht.

### Via het teamportaal (de gewone manier)

1. Ga naar https://zoetgebaar.be/admin en log in met je voornaam en je eigen wachtwoord. Dat wachtwoord krijg je van Rune. Deel het met niemand.
2. Vul bij **Nieuw verkoopmoment** de datum in en wat er te doen is. "Tot en met", "Waar" en "Uur" zijn optioneel.
3. Klik op **In de agenda zetten**. Het moment staat meteen op de website.

Onder **In de agenda** zie je alles wat erin staat, met wie het laatst iets aanpaste. Met **Aanpassen** en **Verwijderen** wijzig je een moment. Voorbije momenten blijven nog 30 dagen grijs in de lijst staan en verdwijnen daarna vanzelf.

Na acht mislukte inlogpogingen blokkeert het portaal een kwartier. Wachtwoord vergeten? Vraag Rune om een nieuw.

### Via GitHub (reserve)

Het portaal is de makkelijkste manier. Momenten in het bestand https://github.com/zoetgebaar/website/blob/main/data/agenda.csv verschijnen ook op de website. Dat bestand pas je aan met het account zoetgebaar:

1. Klik rechtsboven op het potloodje.
2. Laat de eerste regel staan. Zet daaronder één regel per verkoopmoment, bijvoorbeeld:

   ```
   datum,einddatum,uur,wat,waar
   14/12/2026,,10 tot 17 uur,Kerstmarkt,"Wintercircus, Gent"
   19/12/2026,20/12/2026,,Weekendmarkt,Kortrijk
   ```

3. Klik op **Commit changes** en nog eens op **Commit changes**. Binnen enkele minuten staat het op de website.

Goed om te weten:

- Schrijf een datum als `14/12/2026`.
- `einddatum` (voor een moment van meerdere dagen) en `uur` mag je leeg laten. Laat de komma's wel staan, zoals in het voorbeeld.
- Staat er een komma in je tekst, zoals "Wintercircus, Gent", zet die tekst dan tussen "aanhalingstekens".
- Klopt er iets niet in het bestand, dan gaat de wijziging niet online en blijft de vorige agenda staan. Onder **Actions** zie je dan een rood kruis. Klik erop: de melding zegt welke regel je moet nakijken.

## 4. Wat na 31 december?

De Warmste Week loopt tot 31 december. Daarna gaat Zoet Gebaar verder voor Kom op tegen Kanker. Laat Rune begin januari weten of jullie dan het volgende willen:

- de balk bovenaan ("Ten voordele van De Warmste Week") aanpassen;
- het Valentijnsaanbod naar voren schuiven.

## 5. Teksten, prijzen of foto's wijzigen

Stuur een mail naar Rune met wat er moet veranderen. Bij foto's stuur je het bestand mee.
