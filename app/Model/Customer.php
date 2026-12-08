<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Customer model for the customers table.
 *
 * @property int         $id
 * @property string      $nom
 * @property string      $prenom
 * @property string|null $email
 * @property string|null $telephone
 * @property string|null $adresse
 * @property string|null $notes
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class Customer extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'customers');
    }
}
