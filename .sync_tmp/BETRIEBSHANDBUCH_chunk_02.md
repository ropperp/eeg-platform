> member_id zeigen, bei jedem Lauf ungültig). Die Zählpunkte + ALLE Messdaten
> (`eda_measurements`, `eda_interval_data`) werden dagegen bei JEDEM Lauf komplett gelöscht und
> frisch aus dem aktuellen Stand des jeweiligen Vorlage-Mitglieds neu kopiert -- damit "Verbraucher
> 1"/"Einspeiser 1" nach jedem neuen EDA-Import automatisch aktuell bleiben. Damit das ohne
> manuelles Nachtriggern gilt (unabhängig davon, ob die Vorlage-Daten per Auto-Import oder
> manuellem Upload aktualisiert wurden), als täglichen Cron-Job einrichten:
> ```bash
> ( crontab -l 2>/dev/null; echo "30 7 * * * cd /opt/eeg-platform && docker compose exec -T webapp php < scripts/create_demo_members.php >> /var/log/eeg-demo-sync.log 2>&1" ) | crontab -
> ```
> (bewusst 7:30 Uhr, kurz NACH dem täglichen EDA-Auto-Import-Cron um 7:00 Uhr, siehe oben --
> damit ein frisch importierter Tag noch am selben Morgen in die Demo-Daten übernommen wird).
>
> **Wichtig -- "richtiger DEMO-Acc" (Patrick, 05.09.2026):** in ALLEN vier Rollen sind
> ausnahmslos alle Funktionen, Felder und Buttons sichtbar, nichts ist ausgeblendet -- die
> Read-only-Sperre (`Auth::isDemo()`) greift ausschließlich beim tatsächlichen Absenden eines
> Formulars (POST) und zeigt dann eine freundliche Hinweisseite statt eines rohen Fehlers, sonst
> verhält sich die Oberfläche wie bei jedem echten Account. `create_demo_members.php` befüllt
> seither auch Kundennummer, IBAN/BIC/Kontoinhaber (klar erkennbare Platzhatzer-IBAN --
> unbedenklich, da `is_demo`-Mitglieder nie eine `invoices`-Zeile bekommen), Stromlieferant und
> alle Beitritts-Zustimmungen, damit Mitglied-Detailseiten vollständig statt leer wirken.
> Bewusst NICHT vorbelegt: der Vertragsstatus (`contract_bezug_status`/
> `contract_einspeisung_status` bleiben `'none'`) -- ein "signierter" Vertrag ohne echt erzeugte
> PDF-Datei würde beim Ansehen nur einen kaputten Download-Link zeigen. Wer für die Präsentation
> auch einen fertig signierten Beispielvertrag zeigen will: einmalig über den EIGENEN echten
> Obmann-Account (nicht den Demo-Login, der ist read-only) für "Verbraucher 1"/"Einspeiser 1"
> einen Vertrag erzeugen/signieren -- der Demo-Login kann ihn danach ganz normal ansehen.

> **Einmalig nach dem Update vom 06.09.2026** (Live-ESP-Spiegelung für die Demo-Mitglieder --
> Patrick, 05./06.09.2026: "du sollst bitte die Echtzeit-Werte zum Einspeisen von Daniel Ropper
> synchronisieren und die Echtzeit-Daten von Stefanie Schwaiger für den Verbraucher verwenden.
> Aber bitte in Echtzeit."): "Verbraucher 1"/"Einspeiser 1" haben keine eigene ESP32-Hardware --
> statt einer synthetischen Simulation (bewusst abgelehnt, siehe Konversation) spiegelt ein
> DB-Trigger auf `esp_measurements` jetzt JEDE neue Live-Messung des jeweiligen echten
> Vorlage-Zählpunkts sofort (kein Polling, keine Verzögerung) auch auf den zugehörigen
> Demo-Zählpunkt -- echte Live-Daten, nur unter fiktiver Identität. `mqtt-subscriber` schreibt
> ca. alle 5s eine neue Zeile (siehe `migrate_20260903.sql`), die Demo-Kachel "Aktuelle Leistung"
> bewegt sich dadurch im selben Takt wie beim echten Vorlage-Mitglied. Der Trigger zieht dabei
> auch `esp_online`/`esp_last_seen_at`/`meter_reachable` am Demo-Zählpunkt mit, wodurch er auch
> in der "ESP online: X von Y"-Zählung normal mitzählt (bisher blieb er dort unsichtbar, weil
> `esp_last_seen_at` nie gesetzt wurde -- kein Fehler, aber jetzt eben ein "online" wirkender
> Zählpunkt statt einem, der wie "noch nie installiert" aussieht).
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20260906.sql
> docker compose exec -T webapp php < scripts/create_demo_members.php
> ```
> Kein `docker compose up -d --build` nötig (reine DB-Änderung, kein Code in `webapp`/
> `mqtt-subscriber` geändert). Der zweite Befehl trägt bei den beiden Demo-Zählpunkten
> `mirror_source_metering_point_id` auf den jeweiligen echten Vorlage-Zählpunkt ein -- ohne das
> hätte der neue Trigger nichts zu spiegeln. Ab dann läuft die Spiegelung von selbst weiter,
> unabhängig vom täglichen Sync-Cron oben (der ist nur für die EDA-/Abrechnungsdaten nötig).

> **Stolperstein bei der Rollenzuweisung des Demo-Logins (Patrick, 06.09.2026, per Screenshot):**
> im Platform-Admin-Backoffice (`/admin/users/:id` -> "Rolle hinzufügen") erscheint das Feld
> "Mitglied-Identität" erst, NACHDEM in der Rolle-Auswahl "member" ausgewählt wurde -- leicht zu
> übersehen. Wird eine `member`-Rolle OHNE dieses Feld gespeichert, landet sie in `user_roles`
> mit `member_id = NULL` und führt für den Demo-Login ins Leere (kein `members`-Datensatz mit
> `user_id` = Demo-Login, siehe migrate_20260905.sql) -- "Aktuelle Rollen" zeigt dann `member`
> mit Mitglied "--". Das Formular hat seit diesem Update einen Hinweistext dazu bekommen.
> Bereits falsch angelegte Rollen reparieren (räumt eine `member`-Rolle ohne Mitglied-Identität
> auf und trägt stattdessen "Verbraucher 1"/"Einspeiser 1" korrekt ein, sicher erneut ausführbar):
> ```bash
> docker compose exec -T webapp php < scripts/assign_demo_member_roles.php
> ```
> Danach beim Demo-Login einmal neu anmelden (bzw. neu laden, falls gerade eingeloggt), damit die
> Session die neuen Rollen sieht.

> **PII-Maskierung für Obmann/Admin im Demo-Login (Patrick, 06.09.2026: "wie sieht es mit dem
> read only mit ***-verpixelten/unkennbar gemachten Daten bei Obmann und Admin-Acc aus? [...]
> ich möchte das die verwaltung als obmann und admin auch herzeigen können"):** reine
> Code-Änderung, keine Migration/kein Skript nötig -- mit dem nächsten `git pull && docker
> compose up -d --build` aktiv. `demoMask*()` in `functions.php` maskiert personenbezogene
> Felder ECHTER Mitglieder/Logins (NIE die beiden fiktiven Demo-Mitglieder selbst), sobald
> `Auth::isDemo()` aktiv ist -- Vorname: erste 4 Buchstaben + Punkte, Nachname/E-Mail/Adresse/
> IBAN/Zählpunktnummer: komplett unkenntlich, Telefonnummer: nur die letzten 4 Stellen sichtbar,
> Geburtsdatum: komplett maskiert, Profilbild: Default-Avatar statt echtem Foto. Eingebaut in die
> Kernseiten der "Verwaltung": Obmann-Mitgliederliste (`/portal/members`) + Mitglied-Detailseite
> (`/portal/members/:id`), Platform-Admin-Nutzerliste (`/admin`) + Nutzerdetailseite
> (`/admin/users/:id`, inkl. Mitglied-Identität-Auswahlfeld) + EEG-Mitgliederliste
> (`/admin/communities/:id`). Die damals noch offenen Lücken (Aktivitätslog, Beitrittsanträge,
> Postfach, Support-Tickets, Rechnungsliste, Mitglied-Bearbeiten-Formular) sind in späteren
> Updates desselben Tages (siehe die Einträge weiter unten in diesem Abschnitt) alle geschlossen
> worden -- `demoMaskAuditLog()`, `demoMaskApplication(s)()`, `demoMaskNotification(s)()`,
> `demoMaskSupportMessages()`, `demoMaskMembers()` in der Rechnungsliste, sowie `denyDemoPage()`
> für `/portal/members/:id/edit`.

> **Stolperstein Pre-Launch-Popup (Patrick, 06.09.2026, per Screenshot):** ein Demo-Login saß
> beim allerersten Aufruf der Mitglied-Ansicht ("Verbraucher 1"/"Einspeiser 1") hinter dem
> Pre-Launch-Hinweis-Popup ("Willkommen! Ein kurzer Hinweis...") fest -- der "Gelesen"-Button
> dahinter ist ein POST (`/portal/ack-prelaunch`) und wurde von der Read-only-Sperre blockiert,
> landete auf der "Nur Lesezugriff"-Seite statt das Popup zu schließen; da der dahinterliegende
> Seiteninhalt bewusst per `pointer-events:none` gesperrt ist, kam man so gar nicht mehr weiter.
> Behoben: das Popup wird für Demo-Logins jetzt grundsätzlich gar nicht mehr angezeigt (der
> Hinweistext richtet sich an echte, neue Mitglieder und ist für eine Präsentation irrelevant),
> zusätzlich steht `/portal/ack-prelaunch` als zweite, folgenlose Ausnahme neben
> `/portal/switch-role` auf der Demo-Erlaubnisliste in `Router.php` (falls es je doch auftaucht).
> Reine Code-Änderung, kein Migrations-/Setup-Skript nötig -- mit dem nächsten `git pull &&
> docker compose up -d --build` aktiv.

> **Drei Nachbesserungen vom 06.09.2026:**
>
> **1. Energiefluss doppelt gezählt (Patrick: "es dürfen die Daten nicht doppelt in dem
> Energiefluss angezeigt werden"):** die Live-ESP-Spiegelung vom selben Tag (siehe oben) hat
> einen Community-weiten Zähl-Bug ausgelöst -- `communityLivePower()` (Obmann-/Mitglied-Dashboard,
> `/portal/api/live-power`, `/api/v1/live`) UND die öffentliche `/api/live/:slug` (Grundlage von
> `live.stromfueralle.at`, für JEDEN Besucher sichtbar!) summierten Leistung/Energie über ALLE
> Zählpunkte der Community, ohne gespiegelte Demo-Zählpunkte auszuschließen -- die echte Messung
> UND ihre Spiegelung zählten doppelt. Behoben durch `mirror_source_metering_point_id IS NULL`
> in allen betroffenen Summen/Zählungen. Live an einer Scratch-DB verifiziert (500 W echt blieb
> 500 W in der Summe, nicht 1000 W). Reine Code-Änderung.
>
> **2. platform_admin/manager im Demo-Login fehlten trotz manueller Zuweisung:** `scripts/
> assign_demo_member_roles.php` (siehe oben) legt jetzt zusätzlich platform_admin + manager
> selbst an, falls sie fehlen sollten (statt sich nur auf die manuelle Zuweisung über die
> Admin-Oberfläche zu verlassen), UND gibt am Ende den tatsächlichen Rollenstand aus der DB aus:
> ```bash
> docker compose exec -T webapp php < scripts/assign_demo_member_roles.php
> ```
> Sicher erneut ausführbar (prüft vor jedem Insert per SELECT, legt nie eine zweite/doppelte
> Rolle an). Bei Unklarheit über den tatsächlichen Rollenstand: die Ausgabe dieses Skripts ist
> die verlässliche Quelle, nicht die Vermutung über die Admin-Oberfläche.
>
> **3. Einspeiser hatten kein Verbrauchs-Äquivalent-Diagramm (Patrick: "warum haben die
> Einspeiser nicht die Möglichkeit, ihre eingespeiste Leistung in einem Diagramm einzusehen?"):**
> neue, spiegelbildliche Seite `/portal/my/einspeisung` (bzw. `GET
> /api/v1/production/interval` für die App) für Mitglieder mit Einspeise-/Prosumer-Zählpunkten --
> nutzt dieselbe `eda_interval_data`-Tabelle, aber `energy_direction='GENERATION'`. Card dafür
> auf dem Mitglied-Dashboard, analog zur bestehenden Verbrauchs-Karte. Reine Code-Änderung.
>
> Alle drei Punkte reine Code-Änderungen, kein Migrations-/Setup-Skript nötig außer Punkt 2 (das
> bereits bekannte Rollen-Skript) -- mit dem nächsten `git pull && docker compose up -d --build`
> aktiv.

> **Weitere Nachbesserungen vom 06.09.2026, nach dem ersten echten Login-Versuch als Demo-Admin:**
>
> **1. Absturz beim Öffnen von /portal/dashboard als Demo-Admin** ("DB::setCommunity():
> Argument #1 ($communityId) must be of type string, null given"): `scripts/
> assign_demo_member_roles.php` hatte platform_admin mit `community_id=NULL` angelegt (rein
> funktional korrekt, `Auth::isPlatformAdmin()` braucht keine Community) -- `/portal/dashboard`
> leitet aber JEDEN mit `Auth::isManager()` (das gilt auch für platform_admin) auf
> `manager_dashboard.php` weiter, das zwingend eine aktive Community braucht und sonst abstürzt.
> Doppelt behoben: `/portal/dashboard` weicht jetzt auf `/admin` aus, wenn keine Community aktiv
> ist (schützt auch echte platform_admin-Accounts vor demselben Absturz), UND das Rollen-Skript
> setzt für neu angelegte/reparierte platform_admin-Rollen dieselbe Community wie die
> Mitglied-Identitäten (genau wie beim manuellen Anlegen über die Admin-Oberfläche). Ein
> bestehender kaputter Zustand wird beim nächsten Lauf automatisch repariert:
> ```bash
> docker compose exec -T webapp php < scripts/assign_demo_member_roles.php
> ```
