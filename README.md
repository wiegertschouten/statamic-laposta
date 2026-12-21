# Statamic Laposta

Koppel formulieren in Statamic 6.44 of hoger aan Laposta via de Laravel HTTP Client.

## Installatie

Geef Composer leestoegang tot de privérepository en voer in het Statamic-project uit

```sh
composer config repositories.laposta git git@github.com:wiegertschouten/statamic-laposta.git
composer require devomo/statamic-laposta:dev-main
```

Stel `LAPOSTA_API_KEY` in via de omgevingsvariabelen of het bestand `.env`. Statamic laadt de standaardconfiguratie en installeert de gebouwde Control Panel-assets automatisch. Vernieuw indien nodig de configuratiecache en herstart de queueworkers.

## Gebruik

1. Open **Formulieren → kies een formulier → Verbinden → Laposta**.
2. Voeg een connectie toe en kies een lijst. Als je van lijst wisselt, worden de koppelingen voor die connectie direct gewist.
3. Koppel het e-mailadres en de verplichte lijstvelden. Kies formuliervelden waarvan de waarden passen bij het Laposta-veldtype en de eventuele keuzemogelijkheden.
4. Stel zo nodig een voorwaarde in, bijvoorbeeld dat de bezoeker een nieuwsbriefvakje heeft aangevinkt. Sla de connectie op.

Voor elke toepasselijke connectie verstuurt een Laravel-job het IP-adres van de aanvraag en de gekoppelde, ingevulde waarden. Een ontbrekend of ongeldig e-mailadres slaat de aanmelding over. Bestaande relaties worden bijgewerkt, uitgeschreven relaties blijven uitgeschreven en de lijst bepaalt de dubbele opt-in.

Gebruik een asynchrone queue met een actieve worker voor automatische herpogingen bij tijdelijke fouten. Controleer mislukte jobs met `php artisan queue:failed`.

## Ontwikkeling

Voer in deze repository `composer install`, `npm ci`, `npm run build` en `vendor/bin/phpunit tests` uit. Commit de assets in `resources/dist/build` mee. De tests simuleren de Laposta API.
