-- ─────────────────────────────────────────
-- 26.12.2026: Firma und UID-Nummer im Online-Beitritt. Mit UID-Nummer gilt der Antrag als
-- Firmenmitglied: kein SEPA-Lastschriftmandat (Firmenkonten sind für den Einzug nicht
-- freigegeben), Zahlung per Überweisung auf Rechnung. Wird bei der Freigabe in
-- members.company_name / members.invoice_uid übernommen. Idempotent.
-- ─────────────────────────────────────────
ALTER TABLE membership_applications ADD COLUMN IF NOT EXISTS company_name TEXT;
ALTER TABLE membership_applications ADD COLUMN IF NOT EXISTS uid_number TEXT;
