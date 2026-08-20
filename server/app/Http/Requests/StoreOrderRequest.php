<?php

namespace App\Http\Requests;

use App\Domain\Orders\DataTransferObjects\OrderLineData;
use App\Domain\Orders\DataTransferObjects\PlaceOrderData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Shape validation lives HERE; business validation lives in the action.
 * The split: this class answers "is the request well-formed?" (real email,
 * widgets that exist, positive quantities) and the PlaceOrder action
 * answers "can the business honor it?" (sufficient stock). Stock is not
 * checked here because between validation and the transaction another
 * request could take the last unit — only the action's row lock is
 * authoritative.
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        // No auth in the starter; every client may place orders. When
        // Sanctum lands, this is where ownership checks begin.
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'customer_email' => ['required', 'email'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.widget_id' => ['required', 'integer', 'exists:widgets,id'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * The seam between HTTP and Domain: request arrays stop here, typed
     * DTOs continue. The action never sees $request.
     */
    public function toDomainData(): PlaceOrderData
    {
        /** @var array{customer_email: string, lines: list<array{widget_id: int, quantity: int}>} $validated */
        $validated = $this->validated();

        return new PlaceOrderData(
            customerEmail: $validated['customer_email'],
            lines: array_map(
                fn (array $line): OrderLineData => new OrderLineData(
                    widgetId: (int) $line['widget_id'],
                    quantity: (int) $line['quantity'],
                ),
                $validated['lines'],
            ),
        );
    }
}
