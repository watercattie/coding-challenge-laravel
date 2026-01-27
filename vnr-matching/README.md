# VNR-Matching

Eine Laravel-Komponente zur Auflösung von Vermittlernummern (VNR) über verschiedene Formate hinweg.

## Inhaltsverzeichnis

- [Problemstellung](#problemstellung)
- [Datenmodell](#datenmodell)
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

## Datenmodell

```
┌──────────────────┐       ┌──────────────────┐       ┌──────────────────┐
│      users       │       │       vnrs       │       │    companies     │
├──────────────────┤       ├──────────────────┤       ├──────────────────┤
│ id               │◄──────│ user_id          │       │ id               │
│ first_name       │       │ company_id       │──────►│ name             │
│ last_name        │       │ number           │       │ slug             │
│ email            │       │                  │       │                  │
└──────────────────┘       └──────────────────┘       └──────────────────┘
                           UNIQUE(company_id, number)
```

- Ein **User** kann mehrere VNRs bei verschiedenen Companies haben
- Eine **VNR** gehört genau einem User und einer Company
- Pro Company ist jede VNR eindeutig (Unique-Constraint)

---

## Lösungsansatz

### Kandidaten-Generierung (On-the-fly)

Jede Gesellschaft hat eine eigene Rule-Klasse, die aus einem Input alle möglichen Varianten generiert:

```
Input: "654-564"
     ↓
HaftpflichtkasseRule::generateCandidates()
     ↓
Kandidaten: ["654-564", "654564", "00654564"]
     ↓
SQL: SELECT * FROM vnrs WHERE company_id = ? AND number IN (kandidaten)
     ↓
Treffer: "00654564" → User: Max Müller
```

### Warum dieser Ansatz?

1. **Keine Datenbank-Änderungen nötig** – Die VNRs bleiben im Originalformat
2. **Einfach erweiterbar** – Neue Gesellschaft = neue Rule-Klasse
3. **Testbar** – Jede Rule ist isoliert testbar
4. **Performant im vorgesehenen Rahmen** – Die Anzahl der Kandidaten pro Lookup ist klein (typisch <10), sodass `WHERE IN (...)` index-freundlich bleibt
5. **Kontrollierte Komplexität** – Die Anzahl der generierten Kandidaten ist pro Gesellschaft begrenzt; Deduplizierung und Rule-Reihenfolge verhindern exponentielles Wachstum

---

## Architektur

```
┌─────────────────────────────────────────────────────────────────┐
│                        VnrResolver                               │
│  - getMatchForVnr(Company, inputVnr): ?Vnr                       │
│  - getUserForVnr(Company, inputVnr): ?User                       │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
              ┌─────────────────────────┐
              │ CompanyVnrRulesProvider │
              │ - getRuleForCompany()   │
              └─────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                    AbstractCompanyRule                           │
│  - generateCandidates(string $vnr): array  [abstract]           │
│  - normalize(string $vnr): string          [protected]          │
├─────────────────────────────────────────────────────────────────┤
│ HaftpflichtkasseRule │ WwkRule │ AxaRule │ IdealRule │ BayerischeRule │
└─────────────────────────────────────────────────────────────────┘
```

### Komponenten

| Klasse                    | Verantwortung                                                  |
| ------------------------- | -------------------------------------------------------------- |
| `VnrResolver`             | Orchestriert den Lookup, prüft auf Multi-Match                 |
| `CompanyVnrRulesProvider` | Mappt Company-Slug → Rule-Klasse                               |
| `AbstractCompanyRule`     | Basisklasse mit `normalize()`, abstract `generateCandidates()` |

### Company-spezifische Rules

| Rule                   | Logik                                                 |
| ---------------------- | ----------------------------------------------------- |
| `HaftpflichtkasseRule` | `00`-Prefix, Dash nach 3 Zeichen (schließen sich aus) |
| `WwkRule`              | Optionaler `Q`-Prefix                                 |
| `AxaRule`              | `99/`-Prefix, `-000`-Suffix (schließen sich aus)      |
| `IdealRule`            | `00`-Prefix, Dash vor erstem Buchstaben               |
| `BayerischeRule`       | Optionaler Dash, optionales `R` an Position 5         |

---

## Installation & Setup

### Voraussetzungen

- **Docker Desktop** inkl. Docker Compose
- **WSL2** (unter Windows) mit Ubuntu

### Projekt aufsetzen

```bash
cd vnr-matching

# Container starten und Abhängigkeiten installieren
docker compose up -d
docker compose run --rm composer install

# Environment Setup
cp .env.example .env

# Datenbank initialisieren
touch database/database.sqlite
docker compose exec vnr-matching php artisan migrate:fresh --seed

# Funktionalität testen
docker compose exec vnr-matching php artisan test
docker compose exec vnr-matching php artisan vnr:resolve 1 "654-564"
```

---

## Verwendung

### VNR auflösen (Command)

```bash
# Syntax: vnr:resolve {companyId} {inputVnr}
docker compose exec vnr-matching php artisan vnr:resolve 1 "654-564"
```

**Ausgabe:**

```
Searching for VNR '654-564' in company: Haftpflichtkasse Darmstadt

✓ User found!
  Matched VNR in DB: 00654564

+----+------------+-----------+-------------------------+
| ID | First Name | Last Name | Email                   |
+----+------------+-----------+-------------------------+
| 1  | Max        | Müller    | max.mueller@example.com |
+----+------------+-----------+-------------------------+
```

### Beispiel-Commands

```bash
# Haftpflichtkasse (Company 1)
docker compose exec vnr-matching php artisan vnr:resolve 1 "654564"
docker compose exec vnr-matching php artisan vnr:resolve 1 "00654564"
docker compose exec vnr-matching php artisan vnr:resolve 1 "654-564"

# WWK (Company 2)
docker compose exec vnr-matching php artisan vnr:resolve 2 "412548787"
docker compose exec vnr-matching php artisan vnr:resolve 2 "Q412548787"

# AXA (Company 3)
docker compose exec vnr-matching php artisan vnr:resolve 3 "15154184714"
docker compose exec vnr-matching php artisan vnr:resolve 3 "15154184714-000"
docker compose exec vnr-matching php artisan vnr:resolve 3 "99/15154184714"

# Ideal (Company 4)
docker compose exec vnr-matching php artisan vnr:resolve 4 "6674BA23"
docker compose exec vnr-matching php artisan vnr:resolve 4 "006674BA23"
docker compose exec vnr-matching php artisan vnr:resolve 4 "6674-BA23"

# Bayerische (Company 5)
docker compose exec vnr-matching php artisan vnr:resolve 5 "54501R784"
docker compose exec vnr-matching php artisan vnr:resolve 5 "54501-R784"
docker compose exec vnr-matching php artisan vnr:resolve 5 "54501784"
```

### Programmatische Nutzung

```php
use App\Models\Company;
use App\Services\VnrMatching\VnrResolver;

$resolver = app(VnrResolver::class);
$company = Company::where('slug', 'haftpflichtkasse-darmstadt')->first();

// Nur User zurück
$user = $resolver->getUserForVnr($company, '654-564');

// Mit matched VNR
$vnr = $resolver->getMatchForVnr($company, '654-564');
$vnr->number;  // "00654564"
$vnr->user;    // User Model
```

### Neue Gesellschaft hinzufügen

1. **Rule-Klasse erstellen** (`app/Services/VnrMatching/Rules/NeueGesellschaftRule.php`):

```php
class NeueGesellschaftRule extends AbstractCompanyRule
{
    public function generateCandidates(string $vnr): array
    {
        $vnr = $this->normalize($vnr);
        $candidates = [$vnr];

        // Varianten generieren...

        return array_values(array_unique($candidates));
    }
}
```

2. **Provider erweitern** (`CompanyVnrRulesProvider.php`):

```php
private const COMPANY_RULES = [
    // ...
    'neue-gesellschaft' => NeueGesellschaftRule::class,
];
```

3. **Company in DB anlegen**:

```php
Company::create([
    'name' => 'Neue Gesellschaft',
    'slug' => 'neue-gesellschaft',
]);
```

---

## Tests

```bash
# Alle Tests
php artisan test

# Nur Unit-Tests (schnell, ohne DB)
php artisan test --testsuite=Unit

# Nur Feature-Tests (mit DB)
php artisan test --testsuite=Feature

# Mit Coverage (benötigt PCOV: apt install php-pcov)
php artisan test --coverage
```

### Test-Struktur

| Test                          | Typ     | Was wird getestet                              |
| ----------------------------- | ------- | ---------------------------------------------- |
| `VnrMatchingCombinationsTest` | Unit    | Jede Rule generiert alle erwarteten Candidates |
| `CompanyVnrRulesProviderTest` | Unit    | Provider gibt korrekte Rule für Company zurück |
| `VnrResolverTest`             | Feature | Integration mit DB, Edge Cases                 |

### Coverage

Die VNR-Matching Komponenten haben **100% Test-Coverage**:

```
Services/VnrMatching/CompanyVnrRulesProvider ..................................... 100.0%
Services/VnrMatching/Rules/AbstractCompanyRule ................................... 100.0%
Services/VnrMatching/Rules/AxaRule ............................................... 100.0%
Services/VnrMatching/Rules/BayerischeRule ........................................ 100.0%
Services/VnrMatching/Rules/HaftpflichtkasseRule .................................. 100.0%
Services/VnrMatching/Rules/IdealRule ............................................. 100.0%
Services/VnrMatching/Rules/WwkRule ............................................... 100.0%
Services/VnrMatching/VnrResolver ................................................. 100.0%
```

### Code-Qualität

```bash
# PHPStan
docker compose exec vnr-matching vendor/bin/phpstan analyse --memory-limit=256M

# Pint (Code Style)
docker compose exec vnr-matching vendor/bin/pint

# Alle Quality Checks
docker compose exec vnr-matching php artisan test && \
docker compose exec vnr-matching vendor/bin/phpstan analyse --memory-limit=256M && \
docker compose exec vnr-matching vendor/bin/pint --test
```

---

## Designentscheidungen

### Warum company-spezifische Rule-Klassen?

Jede Gesellschaft hat eigene Regeln, die sich teilweise gegenseitig ausschließen:

- Haftpflichtkasse: `00`-Prefix und Dash schließen sich aus (kein `00654-564`)
- AXA: Prefix und Suffix schließen sich aus

Mit generischen Rules und Config wurde das schnell komplex (`skip_prefix_if_contains`, etc.).
Eine Klasse pro Company ist explizit und verständlich.

### Warum keine Normalform in der DB?

Die Aufgabenstellung schließt dies explizit aus:

> _"Das heißt, dass wir eine Normalform in der Datenbank für diese Aufgabe als nicht praktikabel ansehen."_

### Warum AmbiguousVnrMatchException?

Wenn eine VNR zu _mehreren verschiedenen Usern_ matcht, ist das ein Datenproblem:

```php
if ($userIds->count() > 1) {
    throw new AmbiguousVnrMatchException(...);
}
```

Ein Mehrfachmatch ist kein technisches, sondern ein **fachliches Datenproblem** (zwei Makler mit logisch identischer VNR innerhalb einer Gesellschaft). Dieses wird bewusst nicht automatisch aufgelöst – die Exception signalisiert, dass manuelle Klärung erforderlich ist.

---

## Projektstruktur

```
app/
├── Console/Commands/
│   └── VnrResolveDemo.php
├── Models/
│   ├── Company.php
│   ├── User.php
│   └── Vnr.php
└── Services/VnrMatching/
    ├── VnrResolver.php
    ├── CompanyVnrRulesProvider.php
    ├── Rules/
    │   ├── AbstractCompanyRule.php
    │   ├── HaftpflichtkasseRule.php
    │   ├── WwkRule.php
    │   ├── AxaRule.php
    │   ├── IdealRule.php
    │   └── BayerischeRule.php
    └── Exceptions/
        └── AmbiguousVnrMatchException.php

tests/
├── Unit/
│   ├── CompanyVnrRulesProviderTest.php
│   └── VnrMatchingCombinationsTest.php
└── Feature/
    └── VnrResolverTest.php
```

---

## Mögliche Erweiterungen

- **Alias-Tabelle oder kanonische Suchspalte** für sehr große Datenmengen
- **Gewichtung / Scoring von Kandidaten** (exakte Matches vor transformierten)
- **Telemetrie** (Anzahl Kandidaten pro Lookup, Ambiguity Rate)
