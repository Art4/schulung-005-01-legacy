Hier die aus dem Code abgeleiteten **Geschäftsregeln**, gruppiert nach Fachgebiet. Regeln mit `blockiert` verhindern den Vorgang; `Hinweis` warnt nur.

---

## 1. Termin & Lebenszyklus

1. Eine Probe hat genau einen Status: **Vormerkung → Bestätigt → Abgesagt** (`V`/`B`/`X`).
2. Beginn und Ende müssen gültige Uhrzeiten sein und **verschieden**.
3. Proben über Mitternacht sind erlaubt (`Ende < Beginn` → +24 h).
4. Absagen speichert den bisherigen Status; Wiederansetzen stellt ihn wieder her.
5. Jede relevante Änderung wird im **Journal** protokolliert.

---

## 2. Bestätigung (harte Voraussetzungen)

Nur bei Status **Bestätigt**:

6. **Barfußszene** (außer Leseprobe) braucht Raum mit Bodenfreigabe (`floor_ok`).
7. **Technische Zeichen** brauchen eine Inspizienz.
8. **Stunt + vollständiger Durchlauf** braucht Stuntkoordination.
9. **Klaus Kinski** (Person-ID 1) vor 11:00 an Montagen braucht Dispositionsfreigabe (`approved`).
10. Rollenbesetzungen brauchen **Sprachfreigabe** für die Probensprache (Probe überschreibt Produktionssprache).

---

## 3. Raumbelegung

11. Zwei nicht-abgesagte Proben dürfen denselben Raum **nicht zeitlich überlappen** (inkl. Puffer).
12. Bühnenprobe mit Aufbau (`T`): **20 Min** Vorlauf vor Beginn.
13. Nach einer `T`-Probe: **15 Min** Nachlauf; mit **Nebel im Studio**: **30 Min**.
14. Ausnahme: zwei `T`-Proben derselben Produktion mit **gleichem Aufbau** hintereinander → Vorlauf/Nachlauf entfallen (Nebel-30 Min bleiben).
15. Bestätigte Probe darf kollidierende **Vormerkungen** verdrängen, wenn Override gesetzt ist → Vormerkung wird abgesagt.

---

## 4. Personenverfügbarkeit & Wegezeiten

16. Eine Person darf in einer Probe **keine zwei überlappenden Einsätze** haben (andere Rolle oder Einsatzart Probe vs. Maske).
17. Überlappung mit **Maske/Kostümanprobe** ist verboten.
18. Offener **Gast-Hold** blockiert neue Einsätze dieser Person.
19. Zwischen zwei Einsätzen muss genug **Übergangszeit** liegen:
    - anderes Gebäude: **12 Min**, mit Kostümwechsel **25 Min**
    - gleicher Bau, öffentlicher Durchgang: **5 Min**, während Einlassfenster **12 Min**
    - Klaus Kinski nach szenischer Probe: mindestens **30 Min**
20. **Pause (weich):** zwischen bestätigten Probenblöcken mind. **30 Min** durchgehend – sonst nur Hinweis, kein Block.

---

## 5. Bestellungen (Aufruf)

21. Ein Slot ist genau eins von: **Rolle | Person | Ensemble**.
22. Bestellfenster (`a`/`b`) müssen innerhalb der Probe liegen, wenn Reihenfolge fest ist.
23. Maskenvorlauf kommt aus Qualifikation (`mask` Minuten vor Rollenbeginn).
24. Inspizienz und Stuntkoordination gelten als zusätzliche Bestellungen über die ganze Probe.
25. Aufnahmen (`recorded`) zählen nicht als Live-Bestellung.
26. Ensemble: Mitglieder minus Ausschlüsse; nach Aushang ist der Aufruf **eingefroren** (`called`) – nur noch Nachbestellung/Ausnahme.

---

## 6. Besetzung

27. **Stammbesetzung** gilt ab gewähltem Datum für künftige, nicht eingefrorene Proben ohne Einzelabdeckung.
28. Vergangene Proben behalten die bisherige Besetzung (`cover` / `frozen_role`).
29. Zweitbesetzung übernehmen tauscht aktiv ↔ alternate.
30. Aktive Besetzung aufheben: ohne Alternate wird die bisherige zur Alternate.
31. **Bond (`tag=B`) und Vampir (`tag=V`)** derselben Produktion dürfen nicht gleichzeitig aktiv besetzt sein.
32. Einzelabdeckung nur für Rollen, die in der Probe bestellt sind, und nur mit Sprachfreigabe.

---

## 7. Gäste, Zusatz, Ensemble

33. Absage einer **bestätigten** Probe erzeugt für bestellte Gäste offene Holds, bis Absage/anderweitige Zusage erfasst ist.
34. Zusatzbestellung (Maske/Kostüm) darf nicht mit Proben oder anderen Zusätzen kollidieren und nicht bei offenem Gast-Hold.
35. Ensemble-Aufnahme prüft alle noch nicht eingefrorenen Ensemble-Proben neu.

---

## 8. Veröffentlichung

36. Pro Tag höchstens **ein Aushang**.
37. Aushang schreibt alle bestätigten Proben des Tages fest und friert Ensemble-Aufrufe ein.
38. Nach Aushang: Änderungen erscheinen am Brett als **Nachtrag** (Neu / Geändert / Abgesagt).
39. Bestätigte Probe an bereits ausgehängtem Tag schreibt den Snapshot nach.

---

## 9. Requisiten / Foto

40. Zwei gleichzeitige Fototermine dürfen dieselbe **Originalrequisite** nicht teilen.

---

## Kurz: Entscheidungsmatrix

| Regelbereich | Wirkung |
|---|---|
| Raum, Person, Sprache, Technik, Gast-Hold, Requisite, Bond/Vampir | **blockiert** |
| 30-Min-Pause zwischen Proben | **Hinweis** |
| Override bei Raumvormerkung | bestätigt Probe, **sagt Vormerkung ab** |

Wenn du willst, kann ich daraus als Nächstes eine knappe Regel-Tabelle (ID → Trigger → Bedingung → Fehlertext) oder ein Domain-Glossar machen.

