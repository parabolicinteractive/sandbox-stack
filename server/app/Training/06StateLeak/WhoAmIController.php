<?php

declare(strict_types=1);

namespace App\Training\StateLeak06;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reads the caller's identity off the request and echoes it back. Correct
 * on its own terms: it never reuses an object, never caches, and reads the
 * header fresh every time.
 */
final class WhoAmIController
{
    public function __invoke(Request $request): JsonResponse
    {
        $context = new CustomerContext;
        $context->remember((string) $request->header('X-Customer-Email', 'unknown'));

        return response()->json(['customer' => $context->email()]);
    }
}
