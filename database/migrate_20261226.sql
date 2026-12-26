-- ─────────────────────────────────────────
-- 26.12.2026: Firma und UID-Nummer im Online-Beitritt, "Firma geprüft".
-- Firmenkonten gehen nicht per SEPA-Lastschrift. Erst wenn der Obmann die UID-Nummer geprüft hat
-- (company_verified_at gesetzt), zahlt das Mitglied per Überweisung auf Rechnung und fällt aus der
-- Sammellastschrift. Bis dahin gilt das unterschriebene SEPA-Mandat wie bei allen. Idempotent.
-- ─────────────────────────────────────────
ALTER TABLE membership_applications ADD COLUMN IF NOT EXISTS company_name TEXT;
ALTER TABLE membership_applications ADD COLUMN IF NOT EXISTS uid_number TEXT;
ALTER TABLE membership_applications ADD COLUMN IF NOT EXISTS company_verified_at TIMESTAMPTZ;
ALTER TABLE members ADD COLUMN IF NOT EXISTS company_verified_at TIMESTAMPTZ;
