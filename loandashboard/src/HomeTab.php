<?php

namespace GlpiPlugin\Loandashboard;

use Central;
use CommonGLPI;

/**
 * "Loan Dashboard" tab on the Home page (front/central.php), next to Personal View / Global View.
 * Visible only to the profiles ticked in the settings. Shows the full dashboard in an
 * auto-sized frame, so the filters work without leaving the Home page.
 */
class HomeTab extends CommonGLPI
{
    public static function getTypeName($nb = 0)
    {
        return 'Loan Dashboard';
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        if ($item instanceof Central && Settings::canSeeHomeTab()) {
            return self::createTabEntry('Loan Dashboard', 0, null, Menu::getIcon());
        }
        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        if (!($item instanceof Central) || !Settings::canSeeHomeTab()) {
            return false;
        }
        $src = htmlspecialchars(Menu::getSearchURL() . '?embed=1', ENT_QUOTES, 'UTF-8');
        echo '<iframe src="' . $src . '" title="Loan Dashboard" class="w-100 border-0" style="min-height:600px;display:block" scrolling="no"></iframe>';
        return true;
    }
}
