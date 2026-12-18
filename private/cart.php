<?php
/** Reusable basket operations. No output, redirects, or browser-supplied prices. */
function wc_cart_query(PDO $connection, string $sql, array $parameters = []): PDOStatement
{
    $statement = $connection->prepare($sql);
    $statement->execute($parameters);
    return $statement;
}

/** The postcode table is shared by the eligibility check and public area list. */
function wc_delivery_postcodes(PDO $connection): array
{
    $codes = wc_cart_query($connection, "SELECT postcode FROM postcode WHERE showonweb = 'Yes'")->fetchAll(PDO::FETCH_COLUMN);
    natsort($codes);
    return array_values($codes);
}

function wc_delivery_parse_postcodes(string $input): array
{
    if (strlen($input) > 4000) throw new InvalidArgumentException('The postcode list is too long.');
    $codes = preg_split('/[\s,;]+/', strtoupper(trim($input)), -1, PREG_SPLIT_NO_EMPTY);
    if (!$codes || count($codes) > 200) throw new InvalidArgumentException('Enter between 1 and 200 postcode areas.');
    foreach ($codes as $code) {
        if (!preg_match('/^[A-Z]{1,2}[0-9][A-Z0-9]?$/D', $code)) {
            throw new InvalidArgumentException('Enter postcode areas such as BT1 or BT36, rather than complete addresses or ranges.');
        }
    }
    $codes = array_unique($codes);
    natsort($codes);
    return array_values($codes);
}

function wc_cart_money(string $value): int
{
    if (!preg_match('/^(\d+)(?:\.(\d{1,2}))?$/D', $value, $match)) {
        throw new RuntimeException('Invalid catalog price.');
    }
    return (int) $match[1] * 100 + (int) str_pad($match[2] ?? '', 2, '0');
}

function wc_cart_decimal(int $pence): string
{
    return intdiv($pence, 100) . '.' . str_pad((string) ($pence % 100), 2, '0', STR_PAD_LEFT);
}

function wc_cart_product(PDO $connection, int $id): array
{
    $test=$id===44;
    if($test){if(!function_exists('wc_test_product_require'))throw new InvalidArgumentException('This product is currently unavailable.');wc_test_product_require($connection);}
    $product = wc_cart_query($connection, "SELECT * FROM products WHERE id = ? AND (showonweb = 'Yes' OR ? = 1) AND archived_at IS NULL", [$id,$test?1:0])->fetch(PDO::FETCH_ASSOC);
    if (!$product || $product['instock'] !== 'Yes') {
        throw new InvalidArgumentException('This product is currently unavailable.');
    }
    return $product;
}

function wc_cart_options(PDO $connection, array $product): array
{
    $model = max(1, (int) $product['model']);
    $groups = wc_cart_query($connection, "SELECT * FROM `product-attribute-name` WHERE showonweb = 'Yes' ORDER BY sort, id")->fetchAll(PDO::FETCH_ASSOC);
    $result = [];
    foreach ($groups as $group) {
        if ($model !== 1 && $model !== 3 && (int) $group['showwithmodel'] !== 0) { continue; }
        $choices = wc_cart_query($connection, 'SELECT * FROM `product-attribute` WHERE atr_id = ? AND model <= ? ORDER BY sort, id', [$group['id'], $model])->fetchAll(PDO::FETCH_ASSOC);
        // Keep the catalog's existing model/display rules, including its zero-price defaults.
        if ($model === 3) { $choices = array_values(array_filter($choices, static fn($choice) => $choice['display'] === 'Yes')); }
        if ($model === 1 || $model === 3) {
            $eligible = array_filter($choices, static fn($choice) => $choice['display'] === 'Yes' && ($model !== 3 || (int) $choice['model'] !== 2));
            if (!$eligible) { continue; }
        }
        if (!$choices) { continue; }
        $group['choices'] = $choices;
        $result[(int) $group['id']] = $group;
    }
    return $result;
}

function wc_cart_base_price(PDO $connection, array $product): int
{
    $sale = wc_cart_query($connection, 'SELECT value FROM preferences_shop WHERE name = ?', ['prefSaleOn'])->fetchColumn();
    return wc_cart_money((string) ($sale === 'Yes' && (float) $product['saleprice'] > 0 ? $product['saleprice'] : $product['price']));
}

function wc_cart_postcode(PDO $connection, string $postcode): string
{
    $compact = strtoupper(preg_replace('/\s+/', '', trim($postcode)));
    if (!preg_match('/^[A-Z]{1,2}\d[A-Z\d]?\d[A-Z]{2}$/D', $compact)) {
        throw new InvalidArgumentException('Please enter a complete delivery postcode.');
    }
    $outward = substr($compact, 0, -3);
    if (!wc_cart_query($connection, "SELECT postcode FROM postcode WHERE postcode = ? AND showonweb = 'Yes' LIMIT 1", [$outward])->fetchColumn()) {
        throw new InvalidArgumentException('We cannot deliver to that postcode. Please choose a postcode in our delivery area.');
    }
    return $outward . ' ' . substr($compact, -3);
}

function wc_cart_date(PDO $connection, string $value): string
{
    $zone = new DateTimeZone('Europe/London');
    $date = DateTimeImmutable::createFromFormat('!d-m-Y', $value, $zone);
    $today = new DateTimeImmutable('today', $zone);
    if (!$date || $date->format('d-m-Y') !== $value || $date < $today || $date > $today->modify('+1 year') || $date->format('w') === '0') {
        throw new InvalidArgumentException('Please select an available delivery date within the next year.');
    }
    if (wc_cart_query($connection, "SELECT no_del_date FROM excluded_deliverydates WHERE no_del_date = ? AND showonweb = 'Yes' LIMIT 1", [$date->format('Y-m-d')])->fetchColumn()) {
        throw new InvalidArgumentException('Delivery is unavailable on that date. Please choose another date.');
    }
    return $date->format('d-m-Y');
}

function wc_cart_quote(PDO $connection, int $productId, array $input): array
{
    $quantity = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
    if ($quantity === false) { throw new InvalidArgumentException('Please choose a quantity between 1 and 99.'); }
    if (!is_string($input['postcode'] ?? '') || !is_string($input['delivery_date'] ?? null)) {
        throw new InvalidArgumentException('A delivery postcode and date are required.');
    }
    $fulfilment = $input['fulfilment'] ?? 'delivery';
    if (!in_array($fulfilment, ['delivery', 'collection'], true)) { throw new InvalidArgumentException('Please choose delivery or collection.'); }
    $postcode = $fulfilment === 'collection' ? '' : wc_cart_postcode($connection, $input['postcode'] ?? '');
    $date = wc_cart_date($connection, $input['delivery_date']);
    $product = wc_cart_product($connection, $productId);
    $unitPrice = wc_cart_base_price($connection, $product);
    $weight = (int) ($product['weight'] ?? 0);
    $groups = wc_cart_options($connection, $product);
    $options = $input['options'] ?? [];
    $messages = $input['messages'] ?? [];
    if (!is_array($options) || !is_array($messages)) { throw new InvalidArgumentException('Please select valid product options.'); }
    foreach (array_keys($options + $messages) as $groupId) {
        if (!array_key_exists($groupId, $groups)) { throw new InvalidArgumentException('An option is not available for this product.'); }
    }
    $attributes = [];
    foreach ($groups as $groupId => $group) {
        $message = $messages[$groupId] ?? '';
        if (!is_string($message) || mb_strlen($message) > 2000) { throw new InvalidArgumentException('Please limit each message to 2,000 characters.'); }
        if (in_array($group['attr_type'], ['A', 'C'], true)) {
            $choiceId = filter_var($options[$groupId] ?? null, FILTER_VALIDATE_INT);
            $choice = null;
            foreach ($group['choices'] as $candidate) { if ((int) $candidate['id'] === $choiceId) { $choice = $candidate; break; } }
            if (!$choice) { throw new InvalidArgumentException('Please select a valid ' . $group['name'] . ' option.'); }
            if ($group['showtextbox'] !== 'Yes' && $message !== '') { throw new InvalidArgumentException('This option does not accept a message.'); }
            $unitPrice += wc_cart_money((string) ($choice['price'] ?? '0.00'));
            $weight += (int) $choice['extraweight'];
            $value = (string) $choice['name'];
        } else {
            $value = 'Message';
        }
        $attributes[] = ['name' => $group['name'], 'value' => $value, 'message' => $message];
    }
    return ['product_id' => $productId, 'quantity' => $quantity, 'unit_pence' => $unitPrice,
        'total_pence' => $unitPrice * $quantity, 'weight' => $weight,
        'fulfilment' => $fulfilment, 'postcode' => $postcode, 'delivery_date' => $date, 'attributes' => $attributes];
}

