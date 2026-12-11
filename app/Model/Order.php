<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Order model for the orders table.
 *
 * @property int         $id
 * @property int         $customer_id
 * @property int         $user_id
 * @property string      $statut
 * @property float|string $total
 * @property string|null $notes
 * @property string|null $deleted_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property Customer|null $customer
 * @property User|null     $user
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class Order extends ActiveRecord
{
    /** @var array<string,array<int,mixed>> */
    protected array $relations = [
        'customer' => [self::BELONGS_TO, Customer::class, 'customer_id'],
        'user'     => [self::BELONGS_TO, User::class, 'user_id'],
    ];

    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'orders');
    }
}
