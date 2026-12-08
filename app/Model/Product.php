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
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class Product extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'products');
    }
}
