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
 * The starting texts of a fresh install, so the home page opens with a heading for visitors.
 * A shop that already has a heading keeps every text it has.
 */
class M4pHomeintroSeed
{
    /** Texts per language: Polish for a Polish language, English for every other one. */
    private const TEXTS = [
        'pl' => [
            'M4P_HI_TITLE' => 'Hurt dla firm: ceny netto, faktura VAT i dostawa na czas',
            'M4P_HI_LEAD' => 'Po rejestracji firmy widzisz swoje ceny netto i warunki współpracy.',
            'M4P_HI_CTA1_LABEL' => 'Zostań klientem',
            'M4P_HI_CTA2_LABEL' => 'Zaloguj się',
            'M4P_HI_TITLE_B2C' => 'Zakupy dla domu i firmy w jednym sklepie',
            'M4P_HI_LEAD_B2C' => 'Ceny z VAT widać bez logowania, a konto zapamięta adresy dostawy i dane do faktury.',
            'M4P_HI_CTA1_LABEL_B2C' => 'Załóż konto',
            'M4P_HI_CTA2_LABEL_B2C' => 'Zaloguj się',
            'M4P_HI_GREETING' => 'Dzień dobry',
            'M4P_HI_LEAD_IN' => 'Ostatnie zamówienie czeka poniżej. Ilości można zmienić przed dodaniem do koszyka.',
        ],
        'en' => [
            'M4P_HI_TITLE' => 'Wholesale for businesses: net prices, VAT invoices and on-time delivery',
            'M4P_HI_LEAD' => 'Once your company is registered, you see your net prices and terms.',
            'M4P_HI_CTA1_LABEL' => 'Become a customer',
            'M4P_HI_CTA2_LABEL' => 'Sign in',
            'M4P_HI_TITLE_B2C' => 'Shopping for home and business in one store',
            'M4P_HI_LEAD_B2C' => 'Prices with VAT are shown without signing in, and your account remembers delivery addresses and invoice details.',
            'M4P_HI_CTA1_LABEL_B2C' => 'Create an account',
            'M4P_HI_CTA2_LABEL_B2C' => 'Sign in',
            'M4P_HI_GREETING' => 'Good morning',
            'M4P_HI_LEAD_IN' => 'Your last order is below. Change the quantities before adding it to the cart.',
        ],
    ];

    /** @return bool false when a text could not be saved */
    public static function run(): bool
    {
        if (trim((string) Configuration::get('M4P_HI_TITLE', (int) Configuration::get('PS_LANG_DEFAULT'))) !== '') {
            return true;
        }

        $languages = Language::getLanguages(false);
        foreach (array_keys(self::TEXTS['en']) as $key) {
            $values = [];
            foreach ($languages as $language) {
                $values[(int) $language['id_lang']] = self::TEXTS[$language['iso_code'] === 'pl' ? 'pl' : 'en'][$key];
            }
            if (!Configuration::updateValue($key, $values)) {
                return false;
            }
        }

        return true;
    }
}
