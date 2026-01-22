### Einleitung
Folgend findest du, wie besprochen, eine kleine Aufgabe, die eine unserer realen Herausforderungen zeigt.

Damit es für dich nicht ausartet, solltest du nicht mehr als 2-4h dafür investieren.
Bei der Aufgabe geht es primär darum, dass wir zusammen ins Review gehen können, damit wir uns noch besser kennenlernen.

Solltest du noch Fragen haben, dann melde dich bitte gerne!

### Vermittlernummern (VNR)
Die Gesellschaften vergeben eindeutige Nummern an die Makler, um Verträge und andere
Korrespondenzen zuordnen zu können.

Die Vermittlernummer ist innerhalb einer Gesellschaft immer eindeutig.

In sämtlichen Importen in unser System (Verträge und Kunden) wird die VNR genutzt, um
den richtigen Nutzer (Makler) zu ermitteln.

Das Problem ist, dass die Nummer über verschiedene Quellen in unterschiedlichen
Formaten angegeben wird, also mehrere Formate zulässig sind.

Die folgenden Nummern sind hierbei identisch:
- 006674BA23
- 6674BA23
- 6674-BA23

Die Formate sind dabei von Gesellschaft zu Gesellschaft unterschiedlich (siehe Beispiele).

### Aufgabe:
Benötigt wird eine Komponente, die eine der Nummern und die zugehörige Gesellschaft
angegeben bekommt und daraufhin den richtigen Eintrag in der Datenbank
ermittelt. Der Eintrag in der Datenbank kann in **jedem beliebigen der
Formate** vorliegen, die zu der jeweiligen Gesellschaft gehören.

Das heißt, dass wir eine Normalform in der Datenbank für diese Aufgabe als
nicht praktikabel ansehen. Hintergrund ist zum Einen, dass es zwar nur eine
endlich Anzahl an Formaten je Gesellschaft gibt, wir das spezifische Format zum
Zeitpunkt der Anlage der Vermittlernummer aber nicht zwangsweise kennen. Und
zum Anderen natürlich, dass die Aufgabe dann einfach interessanter ist. :)

Zum Zeitpunkt des Imports ist uns die Gesellschaft und die importierte Vermittlernummer
bekannt.

Die Komponente soll uns daraufhin, wenn vorhanden, den User-Eintrag aus der
Datenbank liefern.

Die Datenbank sieht grob so aus:
- Wir haben Gesellschaften, Makler (unsere User) und Vermittlernummern.
- Ein Makler hat mehrere Vermittlernummern.
- Ein Makler kann auch zu einer Gesellschaft verschiedene Nummern haben.

Gesellschaften haben jeweils Vermittlernummern zu mehreren Maklern.

Ein paar Beispiele zu den Formaten (ähnliche Fälle in der Realität).

**Haftpflichtkasse Darmstadt:**
- 00654564
- 654564
- 654-564

**WWK**
- Q412548787
- 412548787

**AXA Versicherung**
- 15154184714-000
- 15154184714
- 99/15154184714

**Ideal Versicherung:**
- 006674BA23
- 6674BA23
- 6674-BA23
(Die Buchstaben sind Teil der Nummer)

**die Bayerische**
- 54501R784
- 54501-R784
- 54501784

Bitte nutze für die Umsetzung ein aktuelles PHP Framework deiner Wahl.
Hierbei kannst du dich direkt mit Composer und Migrations beschäftigen.

Bitte beachte bei der Umsetzung folgende Punkte:
- Das Projekt sollte im Docker Container laufen (inkl. docker-compose.yml).
- Im Projekt sollte es ein Make oder Just File geben mit dem wir das Projekt einfach aufsetzen können (make new).
- Achte auf saubere und gut dokumentierte Schnittstellen!
- Gib uns ein paar kurze Hinweise in der Readme wie wir dein Projekt testen können.

Neben der eigentlichen Umsetzung würden wir uns freuen, wenn du uns auch, wenn
vllt. auch nur stichpunktartig, an deinen Gedanken zur Lösungsfindung teilhaben
lässt.

### Beispielszenario
Wir haben in der Datenbank zu dem Makler Max Mustermann und der Gesellschaft Ideal
die Vermittlernummer „006674BA23“ hinterlegt.
Nun wird ein Vertrag importiert (nur als Beispiel) bei dem die Vermittlernummer „6674-
BA23“ eingetragen ist.
Die Komponente soll dann also auf die Frage, welchem Makler die Vermittlernummer
„6674-BA23“ bei der Ideal-Versicherung gehört mit dem Eintrag (Max, Mustermann)
antworten.

Analog dazu dann die anderen Beispiele zu den Formaten der Gesellschaften.
