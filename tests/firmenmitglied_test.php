<?php

declare(strict_types=1);

// Firmenmitglieder (UID-Nummer, vom Obmann geprüft) zahlen per Überweisung statt SEPA-Lastschrift, 26.12.2026.

test('normalizeUid: Leerzeichen/Punkte weg, Großbuchstaben', function () {
    assertSame('ATU12345678', normalizeUid(' atu 1234.5678 '));
    assertSame('', normalizeUid('  '));
});

test('validateUid: AT streng (ATU + 8 Ziffern), andere EU-Länder grob', function () {
    assertTrue(validateUid('ATU12345678'));
    assertFalse(validateUid('ATU1234567'));
    assertFalse(validateUid('AT12345678'));
    assertTrue(validateUid('DE123456789'));
    assertFalse(validateUid('12345'));
});

test('memberPaysByTransfer: nur mit UID UND geprüft', function () {
    assertFalse(memberPaysByTransfer(null, null));
    assertFalse(memberPaysByTransfer('ATU12345678', null), 'ungeprüfte Firma bleibt bei SEPA');
    assertFalse(memberPaysByTransfer('', '2026-12-26 10:00:00+01'), 'Haken ohne UID zählt nicht');
    assertTrue(memberPaysByTransfer('ATU12345678', '2026-12-26 10:00:00+01'));
});

test('texEscape: Emoji werden entfernt, Umlaute bleiben', function () {
    assertSame('Anna  Müller', texEscape('Anna 😀 Müller'));
    assertSame('Sonne ', texEscape('Sonne ☀️'));
});
