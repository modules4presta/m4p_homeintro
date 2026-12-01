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
 * The customer's last order, its lines at today's prices and availability, and the account manager.
 */
class M4pHomeintroReorder
{
    /** @var Context */
    private $context;

    /** @var int */
    private $packFeature;

    /** @var int */
    private $unitFeature;

    /**
     * @param int $packFeature product feature shown under the name, 0 for none
     * @param int $unitFeature product feature shown under the price, 0 for none
     */
    public function __construct(Context $context, int $packFeature = 0, int $unitFeature = 0)
    {
        $this->context = $context;
        $this->packFeature = $packFeature;
        $this->unitFeature = $unitFeature;
    }

    /** The newest order of the customer in this shop that was not cancelled and did not fail. */
    public function lastOrder(int $idCustomer): ?Order
    {
        $skipped = array_filter([(int) Configuration::get('PS_OS_CANCELED'), (int) Configuration::get('PS_OS_ERROR')]);
        $query = (new DbQuery())
            ->select('id_order')
            ->from('orders')
            ->where('id_customer = ' . $idCustomer)
            ->where('id_shop = ' . (int) $this->context->shop->id)
            ->orderBy('date_add DESC, id_order DESC');
        if ($skipped !== []) {
            $query->where('current_state NOT IN (' . implode(',', $skipped) . ')');
        }
        $idOrder = (int) Db::getInstance()->getValue($query);
        $order = $idOrder ? new Order($idOrder) : null;

        return $order && Validate::isLoadedObject($order) ? $order : null;
    }

    /**
     * @return array<int, array<string, mixed>> one row per order line, available lines first
     */
    public function lines(Order $order, bool $net): array
    {
        $rows = Db::getInstance()->executeS(
            (new DbQuery())
                ->select('product_id, product_attribute_id, product_name, product_quantity, unit_price_tax_excl, unit_price_tax_incl')
                ->from('order_detail')
                ->where('id_order = ' . (int) $order->id)
                ->orderBy('id_order_detail ASC'),
        ) ?: [];
        $sameCurrency = (int) $order->id_currency === (int) $this->context->currency->id;

        $lines = [];
        foreach ($rows as $row) {
            $lines[] = $this->line($row, $net, $sameCurrency);
        }
        usort($lines, static function (array $a, array $b): int {
            return (int) $b['available'] - (int) $a['available'];
        });

        return $lines;
    }

    /**
     * @param array<string, string> $row
     *
     * @return array<string, mixed>
     */
    private function line(array $row, bool $net, bool $sameCurrency): array
    {
        $idLang = (int) $this->context->language->id;
        $idProduct = (int) $row['product_id'];
        $idAttribute = (int) $row['product_attribute_id'];
        $product = new Product($idProduct, false, $idLang);
        $exists = Validate::isLoadedObject($product);
        $features = $exists && ($this->packFeature || $this->unitFeature) ? $this->features($idProduct, $idLang) : [];

        $line = [
            'id_product' => $idProduct,
            'id_product_attribute' => $idAttribute,
            'exists' => $exists,
            'name' => $exists ? $this->displayName($product, $idAttribute, $idLang) : $this->orderedName((string) $row['product_name']),
            'url' => $exists ? $this->context->link->getProductLink($product, null, null, null, $idLang, null, $idAttribute) : '',
            'pack' => $features[$this->packFeature] ?? '',
            'unit' => $features[$this->unitFeature] ?? '',
            'quantity' => (int) $row['product_quantity'],
            'minimal_quantity' => 1,
            'available' => $exists && $this->isAvailable($product, $idAttribute),
            'price_changed' => false,
            'price' => 0.0,
            'price_label' => '',
            'ordered_price_label' => '',
            'value_label' => '',
        ];
        if (!$line['available']) {
            return $line;
        }

        $price = (float) Product::getPriceStatic($idProduct, !$net, $idAttribute ?: null, 6, null, false, true, 1, false, (int) $this->context->customer->id);
        $ordered = (float) ($net ? $row['unit_price_tax_excl'] : $row['unit_price_tax_incl']);
        $minimal = $idAttribute ? (int) (new Combination($idAttribute))->minimal_quantity : (int) $product->minimal_quantity;

        $locale = $this->context->getCurrentLocale();
        $currency = $this->context->currency->iso_code;
        $line['price'] = round($price, 2);
        $line['price_label'] = $locale->formatPrice($line['price'], $currency);
        $line['price_changed'] = $sameCurrency && abs($line['price'] - round($ordered, 2)) >= 0.01;
        $line['ordered_price_label'] = $line['price_changed'] ? $locale->formatPrice(round($ordered, 2), $currency) : '';
        $line['minimal_quantity'] = max(1, $minimal);
        $line['quantity'] = max($line['quantity'], $line['minimal_quantity']);
        $line['value_label'] = $locale->formatPrice($line['price'] * $line['quantity'], $currency);

        return $line;
    }

    /** "Name (colour: black)": the attribute group and value in lower case after the name. */
    private function displayName(Product $product, int $idAttribute, int $idLang): string
    {
        $name = (string) $product->name;
        if (!$idAttribute) {
            return $name;
        }
        $attributes = array_map(static function (array $attribute): string {
            return mb_strtolower((string) $attribute['group']) . ': ' . mb_strtolower((string) $attribute['name']);
        }, Product::getAttributesParams((int) $product->id, $idAttribute) ?: []);

        return $attributes === [] ? $name : $name . ' (' . implode(', ', $attributes) . ')';
    }

    /** The name stored with the order line ("Name - Group : Value, …") in the same form, for removed products. */
    private function orderedName(string $stored): string
    {
        if (!preg_match('/^(.+?)\s+(?:-\s+)?(\S+\s:\s[^,]+(?:,\s*\S+\s:\s[^,]+)*)$/u', $stored, $match)) {
            return $stored;
        }
        $attributes = array_map(static function (string $pair): string {
            [$group, $value] = array_map('trim', explode(' : ', $pair, 2));

            return mb_strtolower($group) . ': ' . mb_strtolower($value);
        }, preg_split('/,\s*/', $match[2]) ?: []);

        return $match[1] . ' (' . implode(', ', $attributes) . ')';
    }

    /**
     * Products on sale in place of the unavailable lines: from their default category or their related products.
     *
     * @param array<int, array<string, mixed>> $lines
     * @param string $source category or accessories
     *
     * @return array<int, array{name: string, url: string}>
     */
    public function substitutes(array $lines, int $limit, string $source): array
    {
        $found = [];
        foreach ($lines as $line) {
            if ($line['available'] || count($found) >= $limit) {
                continue;
            }
            foreach ($this->candidates($line, $lines, $source) as $substitute) {
                if (count($found) >= $limit) {
                    break;
                }
                $found[(int) $substitute->id] = $this->substituteLink($substitute);
            }
        }

        return array_values($found);
    }

    /**
     * The first product on sale in place of one unavailable line.
     *
     * @param array<string, mixed> $line
     * @param array<int, array<string, mixed>> $lines every line of the order, left out of the candidates
     * @param string $source category or accessories
     *
     * @return array{name: string, url: string}|null
     */
    public function substituteFor(array $line, array $lines, string $source): ?array
    {
        foreach ($this->candidates($line, $lines, $source) as $substitute) {
            return $this->substituteLink($substitute);
        }

        return null;
    }

    /**
     * Available products from the default category or the related products of an unavailable line.
     *
     * @param array<string, mixed> $line
     * @param array<int, array<string, mixed>> $lines
     *
     * @return Generator<int, Product>
     */
    private function candidates(array $line, array $lines, string $source): Generator
    {
        $idLang = (int) $this->context->language->id;
        $product = new Product((int) $line['id_product'], false, $idLang);
        if (!Validate::isLoadedObject($product)) {
            return;
        }
        $inOrder = array_map(static function (array $orderLine): int {
            return (int) $orderLine['id_product'];
        }, $lines);
        $ids = $source === 'accessories' ? $this->accessories($product, $inOrder) : $this->sameCategory($product, $inOrder);
        foreach ($ids as $idCandidate) {
            $candidate = new Product($idCandidate, false, $idLang);
            if (Validate::isLoadedObject($candidate) && $this->isAvailable($candidate, 0)) {
                yield $candidate;
            }
        }
    }

    /** @return array{name: string, url: string} */
    private function substituteLink(Product $product): array
    {
        return [
            'name' => (string) $product->name,
            'url' => $this->context->link->getProductLink($product, null, null, null, (int) $this->context->language->id),
        ];
    }

    /**
     * @param int[] $inOrder
     *
     * @return int[]
     */
    private function sameCategory(Product $product, array $inOrder): array
    {
        $rows = Db::getInstance()->executeS(
            (new DbQuery())
                ->select('p.id_product')
                ->from('product_shop', 'p')
                ->where('p.id_category_default = ' . (int) $product->id_category_default)
                ->where('p.id_shop = ' . (int) $this->context->shop->id)
                ->where('p.active = 1')
                ->where('p.visibility IN (\'both\', \'catalog\')')
                ->where('p.id_product NOT IN (' . implode(',', array_map('intval', $inOrder)) . ')')
                ->orderBy('p.id_product ASC'),
        ) ?: [];

        return array_map('intval', array_column($rows, 'id_product'));
    }

    /**
     * @param int[] $inOrder
     *
     * @return int[]
     */
    private function accessories(Product $product, array $inOrder): array
    {
        $ids = array_map('intval', array_column(Product::getAccessoriesLight((int) $this->context->language->id, (int) $product->id) ?: [], 'id_product'));

        return array_values(array_diff($ids, array_map('intval', $inOrder)));
    }

    private function isAvailable(Product $product, int $idAttribute): bool
    {
        if (!$product->active || !$product->available_for_order || $product->visibility === 'none') {
            return false;
        }
        if ($idAttribute && !Validate::isLoadedObject(new Combination($idAttribute))) {
            return false;
        }
        if (!Configuration::get('PS_STOCK_MANAGEMENT')) {
            return true;
        }

        return StockAvailable::getQuantityAvailableByProduct((int) $product->id, $idAttribute ?: null) > 0
            || Product::isAvailableWhenOutOfStock(StockAvailable::outOfStock((int) $product->id));
    }

    /** @return array<int, string> feature values by feature id */
    private function features(int $idProduct, int $idLang): array
    {
        $features = [];
        foreach (Product::getFrontFeaturesStatic($idLang, $idProduct) as $feature) {
            $features[(int) $feature['id_feature']] = (string) $feature['value'];
        }

        return $features;
    }

    /**
     * The account manager assigned in m4p_customermanager, when that module is enabled.
     *
     * @return array{name: string, email: string, phone: string, photo: array<string, mixed>}|null
     */
    public function manager(int $idCustomer): ?array
    {
        if (!Module::isEnabled('m4p_customermanager')) {
            return null;
        }
        $module = Module::getInstanceByName('m4p_customermanager');
        if (!$module || !method_exists($module, 'getManagerForCustomer')) {
            return null;
        }
        $manager = $module->getManagerForCustomer($idCustomer);
        if (!is_array($manager) || empty($manager['email'])) {
            return null;
        }

        return [
            'name' => (string) $manager['name'],
            'email' => (string) $manager['email'],
            'phone' => (string) ($manager['phone'] ?? ''),
            'photo' => is_array($manager['photo'] ?? null) ? $manager['photo'] : [],
        ];
    }
}
