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
 * js/edit.js shows and hides the notification options of the basic edit
 * form through the hidden property, so the template must not give the
 * block an inline display style.
 *
 * This only guards the markup; the behaviour itself needs a browser.
 *
 * @coversNothing
 */
class Kronolith_Unit_EditNotificationOptionsTest extends Horde_Test_Case
{
    public function testNotificationOptionsAreHiddenByAttribute()
    {
        $template = file_get_contents(__DIR__ . '/../../../templates/edit/edit.inc');
        $this->assertSame(
            1,
            preg_match('/<div id="notification_options"[^\n]*/', $template, $match)
        );
        $this->assertStringNotContainsString('style=', $match[0]);
        $this->assertStringContainsString("echo ' hidden'", $match[0]);
        $this->assertStringContainsString(
            "getElementById('notification_options').hidden",
            file_get_contents(__DIR__ . '/../../../js/edit.js')
        );
    }
}
