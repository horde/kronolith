<?php

class Kronolith_Unit_HourFormatTest extends PHPUnit\Framework\TestCase
{
    public function testHourLabelsRespectClockPreference(): void
    {
        $savedPrefs = $GLOBALS['prefs'] ?? null;
        $prefs = $this->createStub(Horde_Prefs::class);
        $prefs->method('getValue')->willReturn(false);
        $GLOBALS['prefs'] = $prefs;

        try {
            $this->assertSame('8am', Kronolith_View_Day::prefHourFormat(8, 0));
            $this->assertSame('12pm', Kronolith_View_Day::prefHourFormat(12, 0));
            $this->assertSame('12am', Kronolith_View_Day::prefHourFormat(24, 0));

            $prefs = $this->createStub(Horde_Prefs::class);
            $prefs->method('getValue')->willReturn(true);
            $GLOBALS['prefs'] = $prefs;
            $this->assertSame('8:05', Kronolith_View_Day::prefHourFormat(8, 5));
        } finally {
            $GLOBALS['prefs'] = $savedPrefs;
        }
    }
}
