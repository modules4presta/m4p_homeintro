<?php

/**
 * m4p_homeintro
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The last order list became a row of product cards: the old default of 8 rows becomes 4 cards and the label of
 * the removed reorder button goes. The logged-in view moves above the home page content. New settings get their defaults.
 */
function upgrade_module_1_2_0(M4p_Homeintro $module): bool
{
    if ((int) Configuration::get('M4P_HI_ROWS') === 8) {
        Configuration::updateValue('M4P_HI_ROWS', 4);
    }
    Configuration::deleteByName('M4P_HI_REORDER_LABEL');

    return $module->registerHook('displayContentWrapperTop') && $module->installDefaults();
}
