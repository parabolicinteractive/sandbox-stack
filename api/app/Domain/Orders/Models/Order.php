<?php

namespace App\Domain\Orders\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A customer order. Created exclusively by the PlaceOrder action — nothing
 * else in the codebase should be newing these up outside of tests.
 *
 * @property int $id
 * @property OrderStatus $status
 * @property string $customer_email
 * @property Carbon|null $created_at
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            // String column in, enum instance out. See OrderStatus for why.
            'status' => OrderStatus::class,
        ];
    }

    /** @return HasMany<OrderLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }
}
