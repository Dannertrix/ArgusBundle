# Argus-Bundle

Meldet den Zustand einer Symfony-Anwendung an [Argus](https://github.com/Dannertrix/Monitoring). Argus fragt die Adresse `/_argus/status` regelmäßig ab. Das Bundle läuft ab PHP 8.2 und Symfony 7.4.

## Installation

```bash
composer config repositories.argus git git@github.com:Dannertrix/ArgusBundle.git
composer require dannertrix/argus-bundle
```

Das Repository ist privat. Jeder Rechner, der `composer install` ausführt, braucht deshalb einen SSH-Key mit Lesezugriff, auch ein Server oder GitHub Actions. Mit dem Typ `git` lädt Composer das Bundle über SSH und braucht kein Token für die GitHub-API.

Symfony Flex trägt das Bundle in `config/bundles.php` ein. Ohne Flex ergänzt du diese Zeile selbst:

```php
Dannertrix\ArgusBundle\ArgusBundle::class => ['all' => true],
```

Lege in Argus eine Prüfung „Integration“ an und trage ihr Token auf dem Server in die `.env.local` ein:

```bash
ARGUS_TOKEN=das_token_aus_argus
```

Nutzt der Server `composer dump-env prod`, führe den Befehl danach erneut aus. Eine Route oder eine Regel in der `security.yaml` ist nicht nötig, weil das Bundle vor der Firewall antwortet.

## Was das Bundle meldet

- Versionen von PHP und Symfony, Umgebung und Debug-Modus
- ob alle Datenbankverbindungen von Doctrine antworten
- freien und gesamten Speicherplatz des Laufwerks, auf dem das Projekt liegt
- Namen und Versionen der installierten Composer-Pakete

Das Bundle meldet keine Passwörter, keine anderen Werte der Konfiguration und keine Fehlertexte. Den Fehler einer Datenbankverbindung schreibt es in das Log der Anwendung.

Argus schickt das Token im Header `X-Argus-Token`. Mit einem falschen Token antwortet das Bundle mit dem Status 401. Ohne `ARGUS_TOKEN` ist die Adresse nicht vorhanden. Betreibe die Anwendung nur über HTTPS, sonst ist das Token unterwegs lesbar.

## Anwendungen ohne Symfony

Jede Anwendung kann dieselbe Meldung unter einer eigenen Adresse ausgeben. In Argus trägst du dann die vollständige Adresse ein. Nur `argus` ist Pflicht und hat immer den Wert 1:

```json
{
    "argus": 1,
    "php": "8.4.1",
    "symfony": "8.2.2",
    "environment": "prod",
    "debug": false,
    "database": true,
    "disk": {"free": 38000000000, "total": 80000000000},
    "packages": [
        {"name": "twig/twig", "version": "v3.11.1", "notification-url": "https://packagist.org/downloads/"}
    ],
    "packages-dev": []
}
```

Der Speicherplatz steht in Byte. `packages` und `packages-dev` haben den Aufbau der `composer.lock`. Ohne `notification-url` gilt ein Paket als privat, und Argus prüft es nicht.

## Tests

```bash
composer install
vendor/bin/phpunit
```
