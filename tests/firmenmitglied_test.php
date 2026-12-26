<?php

declare(strict_types=1);

// Firmenmitglieder (UID-Nummer) zahlen per Überweisung statt SEPA-Lastschrift, 26.12.2026.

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

test('memberNeedsSepaMandate: nur mit IBAN und ohne UID', function () {
    assertTrue(memberNeedsSepaMandate('AT611904300234573201', null));
    assertTrue(memberNeedsSepaMandate('AT611904300234573201', ''));
    assertFalse(memberNeedsSepaMandate('AT611904300234573201', 'ATU12345678'));
    assertFalse(memberNeedsSepaMandate('', null));
});

test('texEscape: Emoji werden entfernt, Umlaute bleiben', function () {
    assertSame('Anna  Müller', texEscape('Anna 😀 Müller'));
    assertSame('Sonne ', texEscape('Sonne ☀️'));
});
