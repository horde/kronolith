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
 * The panels below the event tabs of the basic view are switched by
 * ShowTab() in js/views.js through the hidden property. A panel that the
 * server hides with an inline display style stays invisible when its tab is
 * selected (horde/kronolith#112).
 *
 * @coversNothing
 */
class Kronolith_Unit_EventTabPanelTest extends PHPUnit\Framework\TestCase
{
    public function testActivePanelIsVisible(): void
    {
        $this->assertSame('<div id="Event">', Kronolith::eventTabPanel('Event', true));
    }

    public function testInactivePanelIsHiddenByAttribute(): void
    {
        foreach (['Event', 'EditEvent', 'DeleteEvent'] as $tabname) {
            $this->assertSame(
                '<div id="' . $tabname . '" hidden>',
                Kronolith::eventTabPanel($tabname, false)
            );
        }
    }

    public function testInactivePanelCarriesNoInlineStyle(): void
    {
        $this->assertStringNotContainsString('style', Kronolith::eventTabPanel('EditEvent', false));
    }

    public function testViewsOpenTheirPanelThroughTheHelper(): void
    {
        $lib = dirname(__DIR__, 3) . '/lib/View/';
        foreach (['Event', 'EditEvent', 'DeleteEvent'] as $tabname) {
            $source = file_get_contents($lib . $tabname . '.php');
            $this->assertStringContainsString(
                "Kronolith::eventTabPanel('" . $tabname . "', \$active)",
                $source
            );
            $this->assertStringNotContainsString('display:none', $source);
        }
    }
}
