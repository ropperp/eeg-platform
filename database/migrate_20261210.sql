-- ─────────────────────────────────────────
-- 10.12.2026: Drittes Plattform-Design "Schlicht"
-- Patrick/Fabian: der Glas-Look (Login) wirkt "nach KI". 'schlicht' = ebene Flächen, kein Glas/
-- Verlauf, Serifenüberschrift, Strichzeichnung. Betrifft nur die Anmelde-Seiten (Login,
-- Passwort vergessen, neues Passwort, 2FA); Portal und Website bleiben wie im klassischen Design.
-- Idempotent.
-- ─────────────────────────────────────────
ALTER TABLE platform_settings DROP CONSTRAINT IF EXISTS platform_settings_portal_design_check;
ALTER TABLE platform_settings ADD CONSTRAINT platform_settings_portal_design_check
    CHECK (portal_design IN ('klassisch', 'glas', 'schlicht'));
