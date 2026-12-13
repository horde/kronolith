<?php

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (GPL). If you
 * did not receive this file, see http://www.horde.org/licenses/gpl.
 *
 * @category   Horde
 * @copyright  2026 The Horde Project
 * @license    http://www.horde.org/licenses/gpl GPL
 * @package    Kronolith
 * @subpackage UnitTests
 */

/**
 * Kronolith_Day::getTime() renders the headings of the basic day and week
 * views. Callers pass the user's date_format preference, which holds ICU
 * patterns and named styles, and legacy strftime patterns (horde/kronolith#93).
 *
 * @coversNothing
 */
class Kronolith_Unit_DayTest extends PHPUnit\Framework\TestCase
{
    private mixed $savedPrefs;
    private mixed $savedLanguage;

    protected function setUp(): void
    {
        $this->savedPrefs = $GLOBALS['prefs'] ?? null;
        $this->savedLanguage = $GLOBALS['language'] ?? null;

        $prefs = $this->createStub(Horde_Prefs::class);
        $prefs->method('getValue')->willReturn(1);
        $GLOBALS['prefs'] = $prefs;
        $GLOBALS['language'] = 'en_US';
    }

    protected function tearDown(): void
    {
        $GLOBALS['prefs'] = $this->savedPrefs;
        $GLOBALS['language'] = $this->savedLanguage;
    }

    public function testIcuDatePattern(): void
    {
        $day = new Kronolith_Day(12, 2, 2026);

        $this->assertSame('2026-12-02', $day->getTime('yyyy-MM-dd'));
    }

    public function testIcuDatePatternWithOffset(): void
    {
        $day = new Kronolith_Day(11, 30, 2026);

        $this->assertSame('2026-12-04', $day->getTime('yyyy-MM-dd', 4));
    }

    public function testNamedStyle(): void
    {
        $day = new Kronolith_Day(12, 2, 2026);

        $this->assertSame('12/2/26', $day->getTime('short'));
    }

    public function testWeekdayHeading(): void
    {
        $day = new Kronolith_Day(12, 2, 2026);

        $this->assertSame('Wednesday, 02.', $day->getTime('EEEE, dd.'));
    }

    public function testLegacyStrftimePattern(): void
    {
        $day = new Kronolith_Day(12, 2, 2026);

        $this->assertSame('Wednesday, 02.', $day->getTime('%A, %d.'));
    }

    public function testUsesUserLanguage(): void
    {
        $GLOBALS['language'] = 'de_DE';
        $day = new Kronolith_Day(12, 2, 2026);

        $this->assertSame('Mittwoch, 02.', $day->getTime('EEEE, dd.'));
    }
}
