-- ─────────────────────────────────────────
-- 19.12.2026: Fünftes Plattform-Design "Sand" (Sand + Logo-Grün, Regeln in docs/DESIGN.md).
-- Erweitert nur die erlaubten Werte von portal_design; bestehende Einstellung bleibt. Idempotent.
-- ─────────────────────────────────────────
ALTER TABLE platform_settings DROP CONSTRAINT IF EXISTS platform_settings_portal_design_check;
ALTER TABLE platform_settings ADD CONSTRAINT platform_settings_portal_design_check
    CHECK (portal_design IN ('klassisch', 'glas', 'schlicht', 'modern', 'sand'));
