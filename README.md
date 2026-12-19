# Argus-Bundle

Meldet den Zustand einer Symfony-Anwendung an [Argus](https://github.com/Dannertrix/Monitoring). Argus fragt die Adresse `/_argus/status` regelmäßig ab. Das Bundle läuft mit Symfony 7.4 und 8 (getestet bis 8.2) und braucht PHP 8.2 oder neuer.

## Installation

```bash
composer config repositories.argus vcs https://github.com/Dannertrix/ArgusBundle.git
composer require dannertrix/argus-bundle
```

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

- Versionen von PHP, Symfony und der Anwendung selbst (`version` in der `composer.json`), Umgebung und Debug-Modus
- ob alle Datenbankverbindungen von Doctrine antworten, dazu Name und Version der Datenbank
- die Zahl der Migrationen, die noch nicht ausgeführt sind
- die Zahl der wartenden und der fehlgeschlagenen Nachrichten von Messenger
- freien und gesamten Speicherplatz des Laufwerks, auf dem das Projekt liegt
- Namen und Versionen der installierten Composer-Pakete, und ob sie in der `composer.json` stehen
- Namen und Versionen der JavaScript-Pakete aus der `importmap.php`
- ob `APP_SECRET` in Ordnung, zu kurz, ein bekannter Platzhalter oder leer ist
- die Ergebnisse deiner eigenen Prüfungen
- Arbeitsspeicher, Auslastung und Laufzeit des Servers, wenn er mit Linux läuft und der Hoster die Werte nicht sperrt
- eine feste Auswahl der PHP-Einstellungen wie `memory_limit` und die geladenen Erweiterungen, ohne Pfade und Passwörter
- ob das Session-Cookie nur über HTTPS gesendet wird, ob `display_errors` und OPcache an sind und ob die Ordner für Cache und Logs beschreibbar sind

Das Bundle meldet keine Passwörter, nicht den Wert von `APP_SECRET` und keine Fehlertexte. Den Fehler einer Datenbankverbindung schreibt es in das Log der Anwendung. Die Abfragen ändern nichts an der Datenbank.

Argus schickt das Token im Header `X-Argus-Token`. Mit einem falschen Token und ohne `ARGUS_TOKEN` antwortet die Anwendung wie bei jeder unbekannten Adresse, normalerweise mit dem Status 404. Fremde sehen so nicht, dass das Bundle installiert ist. Betreibe die Anwendung nur über HTTPS, sonst ist das Token unterwegs lesbar.

## Eigene Prüfungen

Deine Anwendung kann eigene Werte melden, zum Beispiel das Alter des letzten Backups. Lege dafür einen Service mit dem Interface `CheckInterface` an. Das Bundle findet ihn von selbst:

```php
use Dannertrix\ArgusBundle\CheckInterface;
use Dannertrix\ArgusBundle\CheckResult;

final class BackupCheck implements CheckInterface
{
    public function getName(): string
    {
        return 'Backup';
    }

    public function run(): CheckResult
    {
        $hours = (int) ((time() - filemtime('/var/backups/app.sql.gz')) / 3600);

        return $hours < 26 ? CheckResult::ok("vor $hours Stunden") : CheckResult::error("Letztes Backup vor $hours Stunden");
    }
}
```

Es gibt die Ergebnisse `ok`, `warning` und `error`. Argus zeigt alle an, schickt aber nur bei `error` eine Nachricht, und erst wenn der Fehler einige Minuten anhält. Argus fragt jede Minute, deshalb muss eine Prüfung schnell sein. Schreibe keine Geheimnisse in den Text.

## Prüfungen von außen

Argus testet einmal am Tag, ob Dateien wie `/.env` oder `/.git/HEAD` öffentlich sind. Diese Anfragen enthalten das Token und den Header `X-Argus-Probe`. Liefert der Webserver die Datei nicht selbst aus, antwortet das Bundle mit dem Status 404. Die Anwendung sieht die Anfrage nicht und kann Argus nicht für einen Angreifer halten. Eine Sperre im Webserver oder mit fail2ban kann Argus trotzdem treffen. Erlaube dort die IP-Adresse von Argus.

## Anwendungen ohne Symfony

Jede Anwendung kann dieselbe Meldung unter einer eigenen Adresse ausgeben. In Argus trägst du dann die vollständige Adresse ein. Nur `argus` ist Pflicht und hat immer den Wert 1:

```json
{
    "argus": 1,
    "php": "8.4.1",
    "symfony": "8.2.2",
    "environment": "prod",
    "debug": false,
    "version": "2.15.0",
    "database": true,
    "database-server": {"name": "MariaDB", "version": "11.8.6"},
    "pending-migrations": 0,
    "messages": {"waiting": 0, "failed": 0},
    "disk": {"free": 38000000000, "total": 80000000000},
    "server": {
        "memory-total": 8000000000, "memory-available": 3000000000,
        "swap-total": 2000000000, "swap-free": 2000000000,
        "cpu-busy": 180, "cpu-total": 1020, "cores": 4,
        "load-1": 0.5, "load-5": 0.4, "load-15": 0.3,
        "uptime": 864000
    },
    "php-settings": {
        "sapi": "fpm-fcgi",
        "ini": {"memory_limit": "256M", "upload_max_filesize": "20M"},
        "extensions": ["curl", "intl", "Zend OPcache"]
    },
    "settings": {
        "secret": "ok",
        "secure-cookie": true,
        "display-errors": false,
        "opcache": true,
        "writable-cache": true,
        "writable-logs": true
    },
    "checks": [
        {"name": "Backup", "status": "ok", "text": "vor 5 Stunden"}
    ],
    "javascript": [
        {"name": "@hotwired/turbo", "version": "8.0.23"}
    ],
    "packages": [
        {"name": "twig/twig", "version": "v3.11.1", "notification-url": "https://packagist.org/downloads/", "direct": true}
    ],
    "packages-dev": []
}
```

Was eine Anwendung nicht weiß, lässt sie weg oder setzt es auf `null`. Für `secret` gibt es die Werte `ok`, `short`, `placeholder` und `missing`. Speicherplatz und Arbeitsspeicher stehen in Byte, `uptime` in Sekunden. `cpu-busy` und `cpu-total` sind Zähler seit dem Start des Servers wie in `/proc/stat`, Argus berechnet die Auslastung aus zwei Meldungen. `packages` und `packages-dev` haben den Aufbau der `composer.lock`. Ohne `notification-url` gilt ein Paket als privat, und Argus prüft es nicht.

## Tests

```bash
composer install
vendor/bin/phpunit
```
