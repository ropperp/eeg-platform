-- ─────────────────────────────────────────
-- 11.12.2026: Viertes Plattform-Design "Modern" und Schalter "Hero-Banner" für die Startseite
-- Patrick: (1) viertes Design, professionell, modern, nicht nach KI; (2) das Foto im Kopf der
-- Startseite (Häuser der Energiegemeinschaft) soll in allen Designs ein- und ausschaltbar sein.
-- hero_banner = true (Standard): Foto bzw. mitgelieferte Landschaft hinter dem Kopfbereich,
-- wie bisher bei "Klassisch" und "Neuer Look". false: ruhiger Kopfbereich ohne Bild.
-- Idempotent.
-- ─────────────────────────────────────────
ALTER TABLE platform_settings DROP CONSTRAINT IF EXISTS platform_settings_portal_design_check;
ALTER TABLE platform_settings ADD CONSTRAINT platform_settings_portal_design_check
    CHECK (portal_design IN ('klassisch', 'glas', 'schlicht', 'modern'));
ALTER TABLE platform_settings ADD COLUMN IF NOT EXISTS hero_banner BOOLEAN NOT NULL DEFAULT true;
