<?php

namespace App\Domain\Orders\Models;

use Database\Factories\WidgetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A thing we sell. `stock` is the on-hand count; PlaceOrder decrements it
 * inside a transaction, so it can never go negative through that path.
 *
 * @property int $id
 * @property string $name
 * @property string $sku
 * @property int $price_cents
 * @property int $stock
 */
class Widget extends Model
{
    /** @use HasFactory<WidgetFactory> */
    use HasFactory;

    // Mass-assignment protection is inverted here: instead of listing every
    // column in $fillable (and forgetting one each migration), we guard the
    // primary key and let the rest through. Safe because nothing in this app
    // ever passes raw request input straight into a model — input crosses a
    // FormRequest and a DTO first. That pipeline is the real guard.
    protected $guarded = ['id'];

    /** @return HasMany<OrderLine, $this> */
    public function orderLines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    // Our models live in App\Domain\Orders\Models, not App\Models, so
    // Laravel's convention-based factory discovery cannot find the factory.
    // Wiring it explicitly costs three lines and removes all the magic.
    protected static function newFactory(): WidgetFactory
    {
        return WidgetFactory::new();
    }
}
