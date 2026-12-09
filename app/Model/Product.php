<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Product model for the products table.
 *
 * @property int         $id
 * @property string      $nom
 * @property string|null $description
 * @property float|string $prix_unitaire
 * @property int|null    $categorie_id
 * @property bool|int    $disponible
 * @property int          $stock
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property Category|null $category
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class Product extends ActiveRecord
{
    /** @var array<string,array<int,mixed>> */
    protected array $relations = [
        'category' => [self::BELONGS_TO, Category::class, 'categorie_id'],
    ];

    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'products');
    }
}
