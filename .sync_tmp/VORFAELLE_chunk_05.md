Betrag dort positiv stehen ("Ihre Gutschrift von €3,90"), während die "Summe netto" in der
Tabelle darüber bewusst weiter negativ bleibt (korrekte Vorzeichenlogik in der Rechenkette).
**Fix:** `$summeLabel`/`$zahlungText` in `webapp/public/index.php` (Route
`/portal/invoices/:id/pdf`) von "Ihr Guthaben" auf "Ihre Gutschrift" umgestellt,
`SUMME_BRUTTO` (nur diese eine Variable, ausschließlich für den grünen Balken in
`rechnung.tex` verwendet) mit `abs()` immer positiv befüllt.

**2. Rechnungsnummer zu lang.** Bisher `RE-260001_RC108175_Muster_Erika` (Jahr+laufende Nummer +
Marktpartner-ID + Nach-/Vorname) -- Patrick: "bitte machen wir da nur die Rechnungsnummer, also
nur RE-260001. Die RC-Nummer und den Vornamen, Namen, lassen wir weg." `Billing::
generateDrafts()` baut die Nummer jetzt nur noch aus Präfix + laufender Nummer zusammen: die
dafür nicht mehr gebrauchte `slugName()`-Hilfsfunktion (Umlaut-Transliteration für den Namensteil)
wurde mit entfernt, da danach ungenutzt. Bereits vergebene, längere Nummern bestehender
Rechnungen bleiben unverändert (kein rückwirkendes Umbenennen, nur neu berechnete/künftige
Läufe betroffen).

**3. Kopfzeilen-Layout (Kundennummer/Rechnungs-Nr./Rechnungsdatum/Fälligkeitsdatum/SEPA-
Mandatsref.) noch nicht final geklärt.** Alle rechtsbündig (`rechnung.tex`, Zeile ~116:
`\begin{tabular}{@{}r r@{}}`) -- Patrick: technisch noch im Druckbereich, "passt mir nicht so
ganz", wollte aber selbst erst nach der kürzeren Rechnungsnummer (Punkt 2) nochmal draufschauen,
ob es dann schon passt. **Bewusst NICHT blind geändert** -- abwarten, ob nach Punkt 2 noch
Bedarf besteht, und falls ja, was genau (z. B. linksbündig statt rechtsbündig, oder eine andere
Spaltenaufteilung) gewünscht ist.

Reine Code-Änderungen (Punkt 1 + 2), kein Migrations-/Setup-Skript nötig -- mit dem nächsten
`git pull && docker compose up -d --build` aktiv.

### Gutschriften-Übersicht zum manuellen Überweisen (26.09.2026)
Es gibt aktuell keinen automatisierten SEPA-Überweisungsexport (nur den bestehenden SEPA-
**Lastschrift**-XML-Export für die einzuziehenden, positiven Salden) -- Guthaben von Mitgliedern
(negativer Rechnungssaldo) musste Patrick bisher Rechnung für Rechnung einzeln öffnen, um
Kontoinhaber/IBAN/Betrag/Verwendungszweck fürs Online-Banking abzutippen. Patrick: "wäre es cool,
wenn da für jeden Kunden so ein Pop-up aufkommt mit dem Kontoinhaber des Bankkontos, IBAN, dem
Betrag und dem Verwendungszweck [...] wo du einfach nur auf einen Button klickst und diese Zeile
dann kopierst [...] dann kann ich somit die Überweisungen alle nach der Reihe gleich an meine
Kunden die Gutschrift überweisen."

**Neue Seite `/portal/billing/gutschriften`** (optional `?run_id=<uuid>` auf einen einzelnen Lauf
eingeschränkt, siehe Nachbesserung unten -- `webapp/src/views/pages/billing_gutschriften.php`,
Route in `webapp/public/index.php`) listet Rechnungen mit
`saldo_eur < 0` auf -- pro Mitglied eine Karte mit Kontoinhaber, IBAN, (falls vorhanden) BIC,
Betrag und Verwendungszweck (= Rechnungsnummer, gleiches Muster wie bei der bestehenden
Mahnungs-E-Mail-Vorlage). **Bewusst EIN eigener „Kopieren"-Button je Einzelfeld statt eines
kombinierten Textblocks** -- ein Online-Banking-Überweisungsformular (Sparkasse u.ä.) hat für
Empfänger/IBAN/Betrag/Verwendungszweck ohnehin getrennte Eingabefelder, ein kombinierter String
müsste beim Einfügen wieder manuell zerlegt werden. Technisch reines `navigator.clipboard.
writeText()` auf `data-value`-Attributen (kein externes Skript, kein CSP-Konflikt -- läuft über
dasselbe `script-src 'self' 'unsafe-inline'` wie die übrigen Inline-`<script>`-Blöcke im Portal),
Button zeigt kurz "Kopiert!" als Feedback.

Betrag und Reihenfolge der Felder folgen exakt derselben Logik wie im Rechnungs-PDF selbst
(`taxBreakdown()` auf `saldo_eur`, `abs($tax['brutto'])` -- siehe "Rechnungs-PDF: Feedback..."
oben) und derselben Anzeigename-Priorität (`invoice_name` > `company_name` > Titel+Vor-/Nachname)
wie `renderInvoicePdf()`, damit der hier angezeigte Betrag garantiert mit dem "Ihre Gutschrift
von ..."-Betrag auf dem PDF übereinstimmt. Kontoinhaber fällt auf den Anzeigenamen zurück, wenn
das separate `kontoinhaber`-Feld leer ist (Konto läuft auf den Namen des Mitglieds -- Regelfall,
siehe Kommentar bei der Beitritts-Route).

**Erreichbar auf zwei Wegen:** (1) automatisch direkt nach `/portal/billing/release`, wenn der
gerade freigegebene Lauf mindestens eine Gutschrift enthält (statt wie bisher immer zurück zur
Abrechnungsliste); (2) jederzeit später über einen neuen "Gutschriften"-Button bei bereits
abgeschlossenen (`status = 'done'`) Läufen in `/portal/billing`.

**Für den Demo-Zugang komplett gesperrt** (`denyDemoPage()`, wie beim WLAN-Info-Feld oder dem
Mitglied-Bearbeiten-Formular) -- echte Kontoinhaber-Namen/IBANs sind dieselbe Sensibilität wie
dort, eine maskierte Version einer reinen Kopier-Liste wäre ohnehin witzlos.

Reine Code-Änderung (neue Route + neue View, keine neue Tabelle/Spalte -- alle nötigen Felder
existieren bereits auf `members`/`invoices`), kein Migrations-/Setup-Skript nötig -- mit dem
nächsten `git pull && docker compose up -d --build` aktiv.

> **Nachbesserung (26.09.2026): Gutschriften als abhakbare Erledigungsliste + Login-Erinnerung +
> E-Mail bei fälliger SEPA-Lastschrift.** Patrick, direkt nach dem ersten Feature oben: "Passt
> das auch, einen Abhaken mit „Überweisung durchgeführt" [...] irgendwie so? Erst wenn's
> durchgeführt ist, soll es dann irgendwo weg sein, damit ich auch nicht vergesse, dass ich noch
> Geld an meine Mitglieder überweisen muss. Vielleicht darf das auch beim Admin und beim Obmann
> jedes Mal bei jedem Login auftauchen [...] und er kommt dann genau mit einem „Später"- oder
> einem „Jetzt durchführen"-Button auf die Seite." Zusätzlich: "Ich möchte gerne per E-Mail
> verständigt werden, wenn die Pre-Notification-Zeit vorbei ist [...] damit ich jetzt die
> SEPA-Lastschrift-XML-Datei bei der Sparkasse hochladen [...] kann."
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20260926.sql
> docker compose up -d --build
> ( crontab -l 2>/dev/null; echo "0 8 * * * cd /opt/eeg-platform && docker compose exec -T webapp php < scripts/sepa_faelligkeit_check.php >> /var/log/eeg-sepa-faelligkeit.log 2>&1" ) | crontab -
> ```
> **1. Gutschriften abhaken.** Neue Spalte `invoices.gutschrift_ausgezahlt_at` -- solange NULL,
> gilt eine Gutschrift als offen. `/portal/billing/gutschriften` (ehemals `/portal/billing/:id/
> gutschriften`, jetzt ohne `:id` und mit optionalem `?run_id=` -- Route + View gemeinsam für den
> Einzellauf-Aufruf UND die kommunityweite Sicht über alle Läufe genutzt) zeigt nur noch OFFENE
> Gutschriften und bekommt pro Karte einen Button "Überweisung durchgeführt"
> (`POST /portal/billing/gutschriften/:invoiceId/erledigt`), der die Spalte setzt -- danach
> verschwindet die Karte aus der Liste. Bewusst KEIN separates "Abbrechen" als eigener
> Datenbank-Zustand: der native Browser-`confirm()`-Dialog vor dem Absenden (gleiches Muster wie
> überall sonst im Portal, z.B. beim Löschen eines Laufs) IST die Abbrechen-Möglichkeit -- ein
> zusätzlicher persistenter "abgebrochen"-Status hätte keinen erkennbaren Nutzen (nichts wurde ja
> tatsächlich unternommen, es bleibt einfach offen).
>
> **2. Login-Erinnerung für Obmann/Platform-Admin.** `layouts/portal.php` zählt bei jedem
> Seitenaufruf (mit aktiver Community, nicht im Demo-Zugang) die offenen Gutschriften der
> Community; sind es mehr als 0 UND wurde die Erinnerung in dieser Login-Sitzung noch nicht mit
> "Später" weggeklickt (`$_SESSION['gutschriften_reminder_dismissed']`), erscheint ein Modal
> (gleiches Muster wie das bestehende Pre-Launch-Popup) mit der Anzahl offener Gutschriften und
> zwei Buttons: "Später" (`POST /portal/gutschriften-erinnerung/spaeter`, blendet das Modal nur
> für den Rest DIESER Sitzung aus) und "Jetzt durchführen" (Link zu
> `/portal/billing/gutschriften`, schließt das Modal nicht dauerhaft -- solange noch offene
> Gutschriften bestehen, erscheint es beim nächsten Seitenaufruf wieder, außer "Später" wurde
> geklickt). Die Dismiss-Flag wird -- exakt wie beim Pre-Launch-Popup -- in
> `Auth::establishSession()` bei JEDEM Login zurückgesetzt, erscheint also wirklich bei jedem
> neuen Login erneut, nicht nur einmal pro Browser-Sitzung.
>
> **3. E-Mail bei fälliger SEPA-Lastschrift.** Neue Spalten `billing_runs.
> sepa_xml_heruntergeladen_at` (wird beim ERSTEN Download der Sammellastschrift-XML unter
> `/portal/billing/:id/sepa-xml` gesetzt, per `COALESCE()` nur einmalig) und `billing_runs.
> sepa_faelligkeit_erinnerung_gesendet_at` (verhindert eine doppelte Mail bei mehrfachem
> Cron-Lauf). Neues Skript `scripts/sepa_faelligkeit_check.php` (gleiches Aufruf-/Empfänger-Muster
> wie `scripts/health_alert.php`, aber pro Community statt platform-weit) prüft täglich alle
> freigegebenen Läufe: ist `released_at + communities.sepa_prenotification_days` (Standard 14
> Tage, dieselbe Frist wie bei der SEPA-Vorabinformation) verstrichen, die Sammellastschrift-XML
> aber noch NICHT heruntergeladen, UND enthält der Lauf überhaupt einzuziehende (nicht nur
> Gutschrift-)Rechnungen, geht eine Mail an alle `manager`-Nutzer dieser Community. Ein reiner
> Gutschriften-Lauf (keine einzuziehende Rechnung) wird dabei sofort als "erledigt" markiert,
> ohne eine Mail zu verschicken -- er braucht ja keine SEPA-Einreichung.
>
> Reine Code-/Migrations-Änderung, kein weiteres Setup-Skript nötig -- mit dem nächsten
> `git pull && docker compose up -d --build` (bzw. der obigen Migration + dem Cron-Eintrag) aktiv.

### EDA-Datenqualitäts-Detailbericht (01.10.2026)
Mit Quartalsende Q3 (Juli-September) stand die erste echte Quartalsabrechnung an. Patrick wollte
vor der Freigabe selbst nachvollziehen können, ob die EDA-Daten dafür schon reif sind, statt
erst beim (automatisch durch `Billing::datenqualitaetProblem()` ohnehin gesperrten) Freigabe-
versuch davon zu erfahren: "kannst du mir [...] sagen, wie viele Daten fehlerhaft sind, also L3?
Wie viele sind L2 und wie viele sind L1? Wenn Daten L2 oder L3 sind, mir sagen, von welchem
Kunden und von welchem Zeitraum [...] ob ich jetzt wirklich die 60 Tage [...] habe, oder ob ich
schon abrechnen kann."

Bisher zeigte `/portal/eda/upload` pro Import nur eine Gesamtzahl ("X belastbar" = L1+L2
zusammengefasst, "Y L3") -- ohne Aufschlüsselung nach L1/L2 getrennt und ohne zu sagen, WELCHE
Zählpunkte/Mitglieder konkret betroffen sind.

**Neue Funktion `edaQualityReport($communityId, $periodFrom, $periodTo)`**
(`webapp/public/index.php`) liest `eda_measurements` für den Zeitraum aus und liefert sowohl die
Zähler (L1/L2/L3 getrennt, nicht mehr zusammengefasst) als auch eine Detailliste jedes NICHT-L1-
Datensatzes (Mitglied, Zählpunkt, Typ, Monat, Qualität) -- gemeinsamer Partial
`webapp/src/views/partials/eda_quality_report.php`, genutzt an zwei Stellen:

1. **Sofort nach jedem Upload** auf `/portal/eda/upload` (für den gerade importierten Monat).
2. **Nachträglich für bereits bestehende Importe** über einen neuen "Details ansehen"-Link in
   der "Bisherige Importe"-Tabelle (sobald L2 oder L3 vorkommt) -> neue Route
