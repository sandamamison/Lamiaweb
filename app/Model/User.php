<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * User model for the users table.
 *
 * @property int         $id
 * @property string      $email
 * @property string      $password_hash
 * @property string      $nom
 * @property string      $prenom
 * @property string      $role
 * @property int         $actif
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $verified_at
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class User extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'users');
    }
}
