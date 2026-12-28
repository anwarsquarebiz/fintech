<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBorrowingIsEnabled
{
    /**
     * Hide the route while customers cannot borrow.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('platform.borrowing_enabled'), 404);

        return $next($request);
    }
}
