<?php

namespace App\Domain\Orders\Models;

/**
 * Backed string enum for order lifecycle state.
 *
 * The database column is a plain string; this enum is the single place the
 * legal values live. Eloquent's enum cast (see Order::casts()) converts on
 * the way in and out, so an impossible status is a TypeError at the boundary
 * instead of bad data discovered weeks later in a report.
 */
enum OrderStatus: string
{
    case Draft = 'draft';
    case Placed = 'placed';
    case Fulfilled = 'fulfilled';
}
