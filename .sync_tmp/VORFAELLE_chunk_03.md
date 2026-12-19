- **Mehrere Zertifikats-Lineages für dieselbe Domain** (z.B. durch `certbot --nginx --expand`,
  siehe oben) — die vhost-Config zeigt dann evtl. nicht mehr auf die Lineage, die tatsächlich
  alle benötigten Domains enthält, oder `certbot --nginx` hat beim Schreiben den
  `server_name`-Block der Hauptdomain verändert. Fix: siehe "www-Subdomain hinzufügen" oben
  (Konsolidierung auf eine Lineage, vhost-Datei explizit selbst schreiben, danach überzählige
  Lineages mit `sudo certbot delete --cert-name <name>` entfernen — erst nach Verifikation!).
- **Auto-Renewal fehlgeschlagen** (Rate-Limit, DNS/Port-80-Problem während Renewal) →
  `sudo certbot renew --dry-run` zum Testen, danach `sudo certbot renew`.
- **nginx wurde nach Renewal/Änderung nicht neu geladen** → `sudo systemctl reload nginx`.
Nach jeder Änderung: `sudo nginx -t && sudo systemctl reload nginx`.

### Raspberry Pi hängt sich auf (im Netz sichtbar, aber kein SSH/Terminal mehr)
Klassischer I/O-Stall (SD-Karte am Ende, RAM/Swap voll, Unterspannung oder volllaufende
Platte). Ausführliche Diagnose, Ursachen und v. a. **Selbstheilung per Hardware-Watchdog**
(Pi rebootet sich bei Einfrieren selbst, ohne dass jemand daheim sein muss):
→ `docs/RASPBERRY_STABILITAET.md`. Im Repo bereits abgesichert: `restart: always` auf allen
Containern (Autostart nach Reboot) und Docker-Log-Rotation (`x-logging` in
`docker-compose.yml`, max. 3 × 10 MB/Container), damit die Logs die Platte nicht volllaufen
lassen.

> **Update (23.09.2026, gehäufte Hänger der letzten 1–2 Wochen):** Bis die eigentliche Ursache
> über die Diagnoseschritte in `docs/RASPBERRY_STABILITAET.md` geklärt ist, läuft als
> Übergangs-Mitigation ein täglicher Zwangs-Reboot um 03:00 Uhr (ca. 1 Minute Downtime, danach
> starten alle Container dank `restart: always` automatisch wieder) -- senkt die
> Wahrscheinlichkeit, dass der Pi tagsüber für Mitglieder unerreichbar hängt:
> ```bash
> echo "0 3 * * * root /sbin/reboot" | sudo tee /etc/cron.d/eeg-daily-reboot
> sudo chmod 644 /etc/cron.d/eeg-daily-reboot
> ```
> Log für Fehler/Neustarts einzelner **Dienste** (nicht des ganzen Pi): `/var/log/eeg-health.log`
> (aus `scripts/health_monitor.sh`, alle 5 Min. per Cron, siehe Abschnitt „Container-Healthchecks
> & Selbstheilung" weiter unten) -- `tail -100 /var/log/eeg-health.log` zeigt die letzten
> Einträge. Hängt dagegen der **ganze Pi** (SSH nicht mehr erreichbar), steht dazu nichts in
> dieser Datei -- dafür `docs/RASPBERRY_STABILITAET.md` Abschnitt 2 (zuerst Journal persistent
> machen, dann nach dem nächsten Hänger `journalctl -b -1`).
>
> **Nachtrag (23.09.2026): beide Diagnose-Voraussetzungen fehlten auf diesem Pi tatsächlich.**
> `tail /var/log/eeg-health.log` → „No such file or directory" (der Cron-Job aus „Container-
> Healthchecks & Selbstheilung" war nie eingerichtet) und `journalctl -b -1` → „no persistent
> journal was found" (Journal nie auf `Storage=persistent` gestellt, siehe
> `docs/RASPBERRY_STABILITAET.md` Abschnitt 2.0). Beides jetzt nachgeholt, zusätzlich der in
> Abschnitt 1 von `docs/RASPBERRY_STABILITAET.md` beschriebene **Hardware-Watchdog** aktiviert
> (bisher ebenfalls nicht gesetzt) -- damit rebootet sich der Pi bei einem kompletten Einfrieren
> künftig selbst nach ~15 s, statt unbegrenzt zu hängen. Der tägliche 3-Uhr-Reboot (oben) aktiviert
> `/dev/watchdog` beim ersten automatischen Neustart mit.
>
> **Nachtrag (24.09.2026): `Storage=persistent` wirkt auf diesem Pi trotz korrekter Konfiguration
> nicht -- journald bleibt dauerhaft beim flüchtigen Runtime-Journal.** Nach einem echten
> Freeze-Vorfall (Vater musste den Pi hart vom Strom trennen, da der Watchdog zu diesem Zeitpunkt
> noch nicht aktiviert war) zeigte sich beim Nachprüfen: `/var/log/journal/<machine-id>/` blieb
> nach jedem Neustart leer bzw. verschwand komplett -- unabhängig von erneutem `mkdir`/
> `systemd-tmpfiles --create`/`journalctl --flush`. Ausführliche Diagnose (u. a. `stat`, `mount`,
> `df`, `systemd-detect-virt` [Ergebnis: `none`, also echte Hardware, kein Container], Prüfung von
> `/etc/machine-id` [korrekt committed, kein First-Boot-Zustand], der vollständigen
> `systemd-journald.service`-Unit [kein Sandboxing/`ProtectSystem`], sogar `SYSTEMD_LOG_LEVEL=debug`
> im laufenden Dienst) fand **keine** Fehlermeldung und **keine** der üblichen Ursachen (Rechte,
> Platz, Container, Maschinen-ID, Config-Syntax, Credential-Override über `ImportCredential=
> journal.*`) -- journald versucht schlicht nie, die persistente Journal-Datei zu öffnen, auch im
> Debug-Log nicht. Vermutlich eine Eigenheit dieses Cloud-Init-Images/dieser systemd-Version, die
> sich per Ferndiagnose nicht weiter eingrenzen ließ, ohne riskant in den laufenden Dienst
> einzugreifen (`strace` auf einem Produktivsystem).
>
> **Workaround statt Ursachenforschung:** `scripts/journal_persist_workaround.sh` legt einen
> eigenen, einfachen Dienst (`journal-persist.service`) an, der `journalctl -f` in eine normale
> Textdatei (`/var/log/journal-persist.log`, per `logrotate` täglich rotiert, 14 Tage) mitschreibt
> -- komplett unabhängig von journalds eigener (hier offenbar kaputter) Speicher-Logik, überlebt
> jeden Reboot einfach als gewöhnliche Datei:
> ```bash
> sudo bash scripts/journal_persist_workaround.sh
> ```
> Nach einem künftigen Hänger/Reboot Logs von VOR dem Absturz also **nicht** über `journalctl -b -1`
> suchen (liefert weiterhin "no persistent journal was found"), sondern direkt in
> `/var/log/journal-persist.log` nachsehen (z. B. um den bekannten Ausfallzeitpunkt herum grep'en).
> `docs/RASPBERRY_STABILITAET.md` Abschnitt 2.0 entsprechend um diesen Hinweis ergänzt.
>
> **Nachtrag (25.09.2026): echter ~28-minütiger Hänger, Watchdog-Reboot deutlich später als
> konfiguriert -- offener Punkt, noch ungeklärt.** Erster echter Praxistest des am selben Tag
> gebauten Erreichbarkeits-Monitorings (Node-RED, siehe unten): Alarm um 22:08:55 Uhr
> ("backend_down", HTTP 503). `uptime -s` zeigte danach einen Neustart erst um **22:27:28 Uhr** --
> rund 28 Minuten Hänger, deutlich länger als der konfigurierte Watchdog-Reboot-Timeout von
> ~2 Minuten (`RebootWatchdogUSec=2min`, siehe `docs/RASPBERRY_STABILITAET.md` Abschnitt 1).
> `journal-persist.log` (siehe oben) hat für genau dieses Zeitfenster **nichts** aufgezeichnet --
> passt zu einem schweren I/O-Stau, der auch das Schreiben der eigenen Log-Datei blockiert hätte,
> nicht zu einem sauberen, plangemäßen Watchdog-Reboot. `vcgencmd get_throttled` direkt danach
> zeigte `0x0` (sauber, keine Unterspannung/Überhitzung als Ursache). Zwei vorangegangene
> Neustarts um 21:56 und 21:58 Uhr (nur ~2 Min. auseinander, ebenfalls vollständig im Log
> sichtbar) waren dagegen kein Systemfehler, sondern Patrick hatte den Pi bewusst zweimal
> manuell neu gestartet, um seiner Mutter die neue Wartungsseite vorzuführen -- nicht mit dem
> eigentlichen Hänger danach verwechseln. **Offene Frage für den nächsten Vorfall:** warum
> petted der Watchdog offenbar so viel länger als konfiguriert, bzw. warum enthält
> `journal-persist.log` für das Hänger-Fenster selbst gar nichts? Bei einer Wiederholung zuerst
> dort nachsehen, ob sich das Muster (Log-Lücke + verzögerter Reboot) wiederholt.
>
> **Nachtrag (26.09.2026): Wiederholung am Folgetag, diesmal mit starkem Hinweis auf die
> Stromversorgung statt Software/Kernel.** Vier vom Node-RED-Monitoring gemeldete Ausfälle
> zwischen 03:09 und 10:18 Uhr -- nach genauerer Analyse aber nur EIN echter Totalabsturz
> (06:48–07:28 Uhr, `uptime -s` zeigte als einzigen Reboot seit dem Vortag `07:22:29`; Patrick
> musste über eine Loxone-Steckdose den Strom hart trennen, kein Watchdog-Reboot hat gegriffen).
> Die übrigen drei Meldungen (03:09, 07:49, 10:09) waren kein zweiter Absturz -- 03:09 passt zum
> täglichen 3-Uhr-Reboot, 07:49 und 10:09 zeigen laut `eeg-health.log` nur kurze
> Container-Nachwehen (`docker compose up -d`-Neustarts durch `health_monitor.sh`, System selbst
> lief laut `uptime -s` durchgehend weiter). **`journal-persist.log` zeigte diesmal exakt dasselbe
> Muster wie beim ersten Vorfall:** komplette Stille von 04:57:13 bis 07:23:04 Uhr (fast 2,5 h),
> dann sofort eine frische Boot-Meldung (`Initial clock synchronization`) -- kein Software-Hänger
> hätte das simple `journalctl -f`-Mitschreiben selbst zum Stillstand gebracht, das spricht für
> einen echten Kernel-/Hardware-Freeze oder einen tatsächlichen Stromausfall.
>
> **Entscheidender Fund: `sudo nvme smart-log /dev/nvme0n1`** (das Gerät bootet von einer NVMe-SSD,
> NICHT von einer SD-Karte, wie die obige Diagnose ursprünglich vermutet hatte -- `df -h` zeigt
> `/dev/nvme0n1p2`). Die SSD selbst ist kerngesund (`critical_warning: 0`, `media_errors: 0`,
> `available_spare: 100%`, `percentage_used: 0%`) -- schließt eine verschlissene/kaputte SSD als
> Ursache aus. **Aber `unsafe_shutdowns: 131` bei nur `power_cycles: 170` insgesamt** -- rund 77%
> aller bisherigen Einschaltvorgänge dieses Geräts folgten auf einen UNSAUBEREN Stromverlust,
> nicht auf ein reguläres Herunterfahren (ein normaler `reboot`, auch der tägliche 3-Uhr-Cron,
> benachrichtigt die SSD vorher ordentlich und zählt nicht als "unsafe"). Bei 1007
> Betriebsstunden insgesamt ist das ein durchgehendes Muster über die gesamte Gerätelaufzeit, das
> die seit 25.09.2026 neu eingerichtete Überwachung jetzt erstmals sichtbar macht -- **deutet
> stark auf ein Problem bei der Stromversorgung selbst hin (Netzteil, Kabel, Steckdose), nicht auf
> Software/Kernel/SD-Karte/SSD.** Nebenbei: `sudo dpkg --configure -a` war nötig (unterbrochener
> dpkg-Zustand, vermutlich Nebenwirkung eines der harten Stromausfälle mitten in einem
> Paket-Vorgang) -- lief beim zweiten Versuch sauber durch.
>
> **Nächster Schritt, physisch vor Ort statt per Fernwartung:** Loxone-Steckdose auf eigene
> Automatisierungen/Zeitschaltungen prüfen, Netzteil/Kabel auf Beschädigung bzw. Unterdimensionierung
> prüfen (Raspberry Pi 5 braucht ein echtes 5V/5A-USB-C-PD-Netzteil), alle Steckverbindungen neu
> stecken, wenn möglich probeweise ein anderes, bekannt funktionierendes Netzteil testen.

### Live-Anzeige (öffentlich, `/api/live/:slug`) zeigt keine Daten
Vorfall 24.08.2026, DREI UNABHÄNGIGE Ursachen nacheinander gefunden -- falls das Symptom wieder
auftritt, alle drei Diagnosewege der Reihe nach prüfen, nicht nur den ersten:

**1. Veraltete GRANTs der eingeschränkten Laufzeit-Rolle (behoben, aber war nicht die ganze
Ursache).** Die Rolle `eeg_app` (siehe `scripts/db_runtime_role_setup.sh`) hatte keine aktuellen
GRANTs mehr -- vermutlich, weil das Skript nach einer neueren Migration nicht erneut gelaufen
ist. Fix, sicher wiederholbar:
```bash
cd /opt/eeg-platform && ./scripts/db_runtime_role_setup.sh
```
Diagnose davor:
```bash
grep APP_DB_USER /opt/eeg-platform/.env               # läuft die Webapp überhaupt als eeg_app?
docker compose logs webapp --tail 100 | grep -i "permission denied\|PDOException"
docker compose exec timescaledb psql -U eeg -d eeg_platform -c "\dp esp_measurements"
```
(`docker compose ...` immer im Repo-Root `/opt/eeg-platform` ausführen, sonst "no configuration
file provided: not found".)

**2. TimescaleDB-SkipScan-Bug bei `NOT IN (SELECT ...)` auf einem Hypertable (eigentliche
Ursache, seit demselben Update behoben).** Nach Fix 1 blieb das Symptom bestehen. Das eigentliche
Log zeigte:
