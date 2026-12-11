<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * OrderLine model for the order_lines table.
 *
 * @property int          $id
 * @property int          $order_id
 * @property int          $product_id
 * @property int          $quantite
 * @property float|string $prix_unitaire
 * @property float|string $sous_total
 * @property Product|null $product
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class OrderLine extends ActiveRecord
{
    /** @var array<string,array<int,mixed>> */
    protected array $relations = [
        'product' => [self::BELONGS_TO, Product::class, 'product_id'],
    ];

    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'order_lines');
    }
}
