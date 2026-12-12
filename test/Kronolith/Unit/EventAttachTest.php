<?php

/**
 * Import of iCalendar ATTACH properties.
 *
 * @author    Torben Dannhauer <torben@dannhauer.de>
 * @copyright 2026 The Horde Project (http://www.horde.org/)
 * @license   http://www.horde.org/licenses/gpl GPLv2
 * @package   Kronolith
 */

use PHPUnit\Framework\TestCase;

class Kronolith_Unit_TestAttachEvent extends Kronolith_Event
{
    /** @var array<int, array{dir: string, name: string, data: string}> */
    public array $written = [];

    public function vfsInit()
    {
        return new Kronolith_Unit_TestAttachVfs($this);
    }
}

class Kronolith_Unit_TestAttachVfs
{
    public function __construct(private Kronolith_Unit_TestAttachEvent $event)
    {
    }

    public function writeData($dir, $filename, $data, $overwrite): void
    {
        $this->event->written[] = [
            'dir' => $dir,
            'name' => $filename,
            'data' => $data,
        ];
    }
}

/**
 * @coversNothing
 */
class Kronolith_Unit_EventAttachTest extends TestCase
{
    public function testUriAttachmentWithoutEncodingDoesNotWarn(): void
    {
        $event = $this->importAttachments([
            ['https://example.com/notes.txt', []],
        ]);

        $this->assertSame('URI attachment', $event->title);
        $this->assertSame([], $event->written);
    }

    public function testBase64AttachmentIsStored(): void
    {
        $event = $this->importAttachments([
            ['https://example.com/notes.txt', []],
            [base64_encode('Hello'), [
                'ENCODING' => 'BASE64',
                'VALUE' => 'BINARY',
                'FMTTYPE' => 'text/plain',
                'X-FILENAME' => 'hello.txt',
            ]],
        ]);

        $this->assertCount(1, $event->written);
        $this->assertSame('hello.txt', $event->written[0]['name']);
        $this->assertSame('Hello', $event->written[0]['data']);
    }

    public function testBase64AttachmentWithoutValueParameterIsStored(): void
    {
        $event = $this->importAttachments([
            [base64_encode('Hello'), [
                'ENCODING' => 'base64',
                'FMTTYPE' => 'text/plain',
            ]],
        ]);

        $this->assertCount(1, $event->written);
        $this->assertNotSame('', $event->written[0]['name']);
        $this->assertSame('Hello', $event->written[0]['data']);
    }

    /**
     * @param array<int, array{0: string, 1: array<string, string>}> $attachments
     */
    private function importAttachments(array $attachments): Kronolith_Unit_TestAttachEvent
    {
        $calendar = new Horde_Icalendar();
        $vEvent = Horde_Icalendar::newComponent('vevent', $calendar);
        $vEvent->setAttribute('UID', 'attach-uri@example.com');
        $vEvent->setAttribute('SUMMARY', 'URI attachment');
        $vEvent->setAttribute('DTSTART', new Horde_Date('2026-01-01 10:00:00'));
        $vEvent->setAttribute('DTEND', new Horde_Date('2026-01-01 11:00:00'));
        foreach ($attachments as [$value, $params]) {
            $vEvent->setAttribute('ATTACH', $value, $params);
        }

        $warnings = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$warnings): bool {
            $warnings[] = $errstr;
            return true;
        });
        try {
            $driver = new Kronolith_Driver([], 'unavailable');
            $driver->calendar = 'foo';
            $event = new Kronolith_Unit_TestAttachEvent($driver);
            $event->fromiCalendar($vEvent);
        } finally {
            restore_error_handler();
        }

        foreach ($warnings as $warning) {
            $this->assertStringNotContainsString('ENCODING', $warning, $warning);
        }

        return $event;
    }
}
