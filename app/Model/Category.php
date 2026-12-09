<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Category model for the categories table.
 *
 * @property int         $id
 * @property string      $nom
 * @property string|null $description
 * @property string|null $created_at
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class Category extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'categories');
    }
}
