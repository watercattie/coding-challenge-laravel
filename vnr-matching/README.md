# VNR-Matching

Eine Laravel-Komponente zur Auflösung von Vermittlernummern (VNR) über verschiedene Formate hinweg.

## Inhaltsverzeichnis

- [Problemstellung](#problemstellung)
- [Lösungsansatz](#lösungsansatz)
- [Architektur](#architektur)
- [Installation & Setup](#installation--setup)
- [Verwendung](#verwendung)
- [Tests](#tests)
- [Designentscheidungen](#designentscheidungen)

---

## Problemstellung

Versicherungsgesellschaften vergeben Vermittlernummern an Makler. Diese VNRs können über verschiedene Quellen in unterschiedlichen Formaten ankommen:

| Gesellschaft     | Mögliche Formate                                   |
| ---------------- | -------------------------------------------------- |
| Haftpflichtkasse | `00654564`, `654564`, `654-564`                    |
| WWK              | `Q412548787`, `412548787`                          |
| AXA              | `15154184714-000`, `15154184714`, `99/15154184714` |
| Ideal            | `006674BA23`, `6674BA23`, `6674-BA23`              |
| die Bayerische   | `54501R784`, `54501-R784`, `54501784`              |

**Herausforderung:** In der Datenbank kann die VNR in _jedem_ dieser Formate vorliegen. Eine Normalform ist nicht praktikabel, da das genaue Format bei der Anlage nicht immer bekannt ist.

---

## Lösungsansatz

### Kandidaten-Generierung (On-the-fly)

Statt einer Match-Keys-Tabelle generieren wir zur Laufzeit alle möglichen Varianten der eingegebenen VNR:

```
Input: "6674-BA23"
     ↓
Kandidaten: ["6674-BA23", "6674BA23", "006674BA23", "0006674BA23", ...]
     ↓
SQL: SELECT * FROM vnrs
     WHERE company_id = ? AND number IN (kandidaten)
     ↓
Treffer: "006674BA23" → User: Max Mustermann
```

### Warum dieser Ansatz?

1. **Keine Datenbank-Änderungen nötig** - Die VNRs bleiben im Originalformat
2. **Flexibel erweiterbar** - Neue Formate = neue Rule-Klasse + Config
3. **Testbar** - Jede Rule ist isoliert testbar
4. **Performant genug** - Bei 5-20 Kandidaten ist `WHERE IN (...)` schnell

---

## Architektur

```
┌─────────────────────────────────────────────────────────────────┐
│                        VnrResolver                               │
│  - resolve(Company $company, string $inputVnr): ?User           │
└─────────────────────────────────────────────────────────────────┘
                              │
              ┌───────────────┼───────────────┐
              ▼                               ▼
┌─────────────────────────┐     ┌─────────────────────────────────┐
│ CompanyVnrRulesProvider │     │    VnrCandidateGenerator        │
│ - for(Company): Rule[]  │     │ - generateCandidates(): array   │
└─────────────────────────┘     └─────────────────────────────────┘
              │                               │
              ▼                               │
┌─────────────────────────┐                   │
│    VnrRulesFactory      │                   │
│ - createFromConfig()    │                   │
└─────────────────────────┘                   │
              │                               │
              ▼                               ▼
┌─────────────────────────────────────────────────────────────────┐
│                         Rule Interface                           │
│  - generate(string $normalized): array                          │
│  - priority(): int                                              │
├─────────────────────────────────────────────────────────────────┤
│ AllowLeadingZeros │ AllowDashRemoval │ AllowDashAfterChars      │
│ OptionalPrefix    │ OptionalSuffix   │ RemoveCharacter          │
└─────────────────────────────────────────────────────────────────┘
```

### Komponenten

| Klasse                    | Verantwortung                                                      |
| ------------------------- | ------------------------------------------------------------------ |
| `VnrResolver`             | Orchestriert den Lookup, prüft auf Multi-Match                     |
| `CompanyVnrRulesProvider` | Lädt Rules für eine Company aus der Config                         |
| `VnrRulesFactory`         | Konvertiert Config-Array → Rule-Objekte, sortiert nach Priority    |
| `VnrCandidateGenerator`   | Wendet Rules kumulativ an, Set-basierte Dedupe, max. 50 Kandidaten |
| `Rule` (Interface)        | Definiert `generate()` und `priority()`                            |

### Rule-Prioritäten

Die Reihenfolge der Rules ist wichtig - z.B. muss Leading-Zeros-Padding _nach_ Dash-Entfernung passieren:

| Rule                | Priority | Grund                                   |
| ------------------- | -------- | --------------------------------------- |
| RemoveCharacter     | 10       | Ändert Zeichenanzahl                    |
| AllowDashRemoval    | 20       | Ändert Zeichenanzahl                    |
| AllowDashAfterChars | 20       | Ändert Zeichenanzahl                    |
| OptionalPrefix      | 30       | Ändert Länge                            |
| OptionalSuffix      | 30       | Ändert Länge                            |
| AllowLeadingZeros   | **99**   | Muss zuletzt - Padding auf finale Länge |

---

## Installation & Setup

### Voraussetzungen

- **Docker Desktop** inkl. Docker Compose
- **WSL2** (unter Windows) mit Ubuntu

### Docker-Setup

Das Projekt verwendet eine eigene Docker-Konfiguration mit drei Containern:

| Container      | Image              | Funktion              |
| -------------- | ------------------ | --------------------- |
| `vnr-matching` | php:8.4-fpm-alpine | PHP-FPM für Laravel   |
| `nginx`        | nginx:alpine       | Webserver (Port 80)   |
| `composer`     | composer:2         | Dependency Management |

#### Warum kein Laravel Sail?

Das offizielle `laravelsail/php84-composer` Image hatte zum Zeitpunkt der Entwicklung Kompatibilitätsprobleme mit PHP 8.4. Die Container starteten, aber `php artisan` Befehle schlugen fehl. Die Lösung war ein eigenes Setup mit:

- `php:8.4-fpm-alpine` - Schlankes PHP-FPM Image
- `nginx:alpine` - Separater Webserver (Sail nutzt intern einen anderen Ansatz)
- `composer:2` - Dedizierter Container für Composer-Befehle

Die Nginx-Konfiguration liegt unter `.docker/nginx/default.conf`.

### Projekt aufsetzen

```bash
cd vnr-matching

# Abhängigkeiten installieren
docker compose run --rm composer install

# Environment kopieren
cp .env.example .env

# SQLite-Datenbank anlegen
touch database/database.sqlite

# Container starten
docker compose up -d

# Migrationen und Seeding
docker compose exec vnr-matching php artisan migrate --seed
```

### Environment (.env)

```env
APP_NAME="VNR Matching"
DB_CONNECTION=sqlite
DB_DATABASE=/var/www/html/database/database.sqlite
```

---

## Verwendung

### VNR auflösen (Command)

```bash
# Syntax: vnr:resolve {companyId} {inputVnr}
docker compose exec vnr-matching php artisan vnr:resolve 4 "6674-BA23"
```

**Ausgabe:**

```
Searching for VNR '6674-BA23' in company: Ideal Versicherung

✓ User found!

+----+------------+-----------+-------------------------+
| ID | First Name | Last Name | Email                   |
+----+------------+-----------+-------------------------+
| 1  | Max        | Müller    | max.mueller@example.com |
+----+------------+-----------+-------------------------+
```

### Programmatische Nutzung

```php
use App\Models\Company;
use App\Services\VnrMatching\VnrResolver;

$resolver = app(VnrResolver::class);
$company = Company::where('slug', 'ideal-versicherung')->first();

$user = $resolver->getUserForVnr($company, '6674-BA23');
// → User { first_name: "Max", last_name: "Müller" }
```

### Neue Gesellschaft hinzufügen

1. **Config erweitern** (`config/vnr-rules.php`):

```php
'neue-gesellschaft' => [
    'allow_leading_zeros' => true,
    'target_length' => 8,
    'optional_prefix' => 'ABC',
],
```

2. **Company in DB anlegen** (Seeder oder manuell):

```php
Company::create([
    'name' => 'Neue Gesellschaft',
    'slug' => 'neue-gesellschaft', // muss mit Config-Key übereinstimmen
]);
```

---

## Tests

```bash
# Alle Tests
docker compose exec vnr-matching php artisan test

# Mit Coverage
docker compose exec vnr-matching php artisan test --coverage

# Nur Feature-Tests
docker compose exec vnr-matching php artisan test --filter=VnrResolverTest
```

### Test-Abdeckung

- **18 Tests**, **50 Assertions**
- Alle 5 Gesellschaften mit verschiedenen Input-Formaten
- Edge Cases: Case-Insensitivity, Leerzeichen, Multi-Match Exception

### Code-Qualität

```bash
# PHPStan (Level 5)
docker compose run --rm composer exec phpstan -- analyse

# Pint (Code Style)
docker compose run --rm composer exec pint -- --test
```

---

## Designentscheidungen

### Warum keine Normalform in der DB?

Die Aufgabenstellung schließt dies explizit aus:

> _"Das heißt, dass wir eine Normalform in der Datenbank für diese Aufgabe als nicht praktikabel ansehen."_

In der Realität könnte eine `canonical_vnr`-Spalte sinnvoll sein, aber für diese Challenge generieren wir Kandidaten on-the-fly.

### Warum Rule-Pattern statt einfache Funktionen?

1. **Single Responsibility** - Jede Rule macht genau eine Transformation
2. **Open/Closed** - Neue Formate = neue Klasse, kein Ändern bestehenden Codes
3. **Testbarkeit** - Jede Rule ist isoliert testbar
4. **Priority-System** - Reihenfolge ist explizit und selbst-dokumentierend

### Warum kumulative Kandidaten-Generierung?

Rules werden auf _alle bisherigen Kandidaten_ angewendet, nicht nur auf den Input:

```
Input: "6674-BA23"
Nach AllowDashAfterChars: ["6674-BA23", "6674BA23"]
Nach AllowLeadingZeros:   ["6674-BA23", "6674BA23", "06674-BA23", "006674BA23", ...]
```

So werden auch kombinierte Transformationen abgedeckt (z.B. Dash entfernen UND Nullen auffüllen).

**Performance-Schutz:** Um kombinatorische Explosionen zu verhindern, ist die Kandidatenanzahl auf 50 begrenzt (`MAX_CANDIDATES`). Bei Überschreitung wird eine `RuntimeException` geworfen – ein Hinweis auf fehlerhafte Rule-Konfiguration.

### Warum AmbiguousVnrMatchException?

Wenn eine VNR zu _mehreren verschiedenen Usern_ matcht, ist das ein Datenproblem. Statt stillschweigend den ersten zu nehmen, werfen wir eine Exception:

```php
if ($uniqueUserIds->count() > 1) {
    throw new AmbiguousVnrMatchException(...);
}
```

### Alternative Ansätze (nicht gewählt)

| Ansatz             | Pro             | Contra                              |
| ------------------ | --------------- | ----------------------------------- |
| Match-Keys-Tabelle | O(1) Lookup     | Zusätzliche Tabelle, Sync-Aufwand   |
| Normalform in DB   | Einfacher Query | Widerspricht Aufgabenstellung       |
| Regex pro Company  | Flexibel        | Schwer wartbar, keine Kombinationen |

---

## Projektstruktur

```
app/
├── Console/Commands/
│   └── VnrResolveDemo.php        # Demo-Command
├── Models/
│   ├── Company.php
│   ├── Vnr.php
│   └── User.php
└── Services/VnrMatching/
    ├── VnrResolver.php           # Haupt-Service
    ├── CompanyVnrRulesProvider.php
    ├── VnrCandidateGenerator.php
    ├── VnrRulesFactory.php
    ├── Rules/
    │   ├── Rule.php              # Interface
    │   ├── AllowLeadingZeros.php
    │   ├── AllowDashRemoval.php
    │   ├── AllowDashAfterChars.php
    │   ├── OptionalPrefix.php
    │   ├── OptionalSuffix.php
    │   └── RemoveCharacter.php
    └── Exceptions/
        └── AmbiguousVnrMatchException.php

config/
└── vnr-rules.php                 # Rules pro Gesellschaft

tests/
├── Feature/VnrResolverTest.php   # Integration Tests
└── Unit/VnrRulesFactoryTest.php  # Unit Tests
```
