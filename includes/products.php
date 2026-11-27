
<?php

require_once __DIR__ . '/db.php';

/*
|--------------------------------------------------------------------------
| Load active products from the database
|--------------------------------------------------------------------------
*/

$products = [];

$productQuery = "
    SELECT
        p.product_id,
        p.product_name,
        p.sku,
        p.brand,
        p.description,
        p.price,
        p.original_price,
        p.stock_quantity,
        p.warranty,
        p.image,
        p.status,
        c.category_name
    FROM products p
    INNER JOIN categories c
        ON p.category_id = c.category_id
    WHERE p.status = 'active'
      AND c.status = 'active'
    ORDER BY p.created_at DESC, p.product_id DESC
";

$productResult = $conn->query($productQuery);

if ($productResult) {

    while ($row = $productResult->fetch_assoc()) {

        $productId = (int)$row['product_id'];

        $originalPrice = (float)($row['original_price'] ?? 0);
        $price = (float)$row['price'];

        $products[$productId] = [
            'product_id' => $productId,
            'name' => $row['product_name'],
            'sku' => $row['sku'] ?? '',
            'brand' => $row['brand'],
            'category' => $row['category_name'],
            'description' => $row['description'],
            'price' => $price,
            'old_price' => $originalPrice,
            'stock_quantity' => (int)$row['stock_quantity'],
            'warranty' => $row['warranty'] ?? '',
            'image' => $row['image'] ?? '',
            'badge' => ($originalPrice > $price) ? 'SALE' : '',
            'cpu' => 'Not specified',
            'ram' => 'Not specified',
            'storage' => 'Not specified',
            'gpu' => 'Not specified',
            'specifications' => []
        ];
    }
}

/*
|--------------------------------------------------------------------------
| Load flexible product specifications
|--------------------------------------------------------------------------
*/

$specQuery = "
    SELECT
        ps.product_id,
        ps.spec_name,
        ps.spec_value
    FROM product_specs ps
    INNER JOIN products p
        ON ps.product_id = p.product_id
    WHERE p.status = 'active'
    ORDER BY ps.spec_id ASC
";

$specResult = $conn->query($specQuery);

if ($specResult) {

    while ($spec = $specResult->fetch_assoc()) {

        $productId = (int)$spec['product_id'];

        if (!isset($products[$productId])) {
            continue;
        }

        $specName = trim($spec['spec_name']);
        $specValue = trim($spec['spec_value']);

        $products[$productId]['specifications'][$specName] = $specValue;

        // Map flexible specification names to storefront fields.
        $normalizedName = strtolower($specName);

        if (in_array($normalizedName, ['cpu', 'processor'], true)) {
            $products[$productId]['cpu'] = $specValue;
        }

        if (in_array($normalizedName, ['ram', 'memory'], true)) {
            $products[$productId]['ram'] = $specValue;
        }

        if (in_array($normalizedName, ['storage', 'ssd', 'hard drive'], true)) {
            $products[$productId]['storage'] = $specValue;
        }

        if (in_array($normalizedName, ['gpu', 'graphics', 'graphics card'], true)) {
            $products[$productId]['gpu'] = $specValue;
        }
    }
}

/*
|--------------------------------------------------------------------------
| Price formatting
|--------------------------------------------------------------------------
*/

if (!function_exists('money')) {
    function money($amount)
    {
        return number_format((float)$amount, 0, ',', '.') . '₫';
    }
}

?>
