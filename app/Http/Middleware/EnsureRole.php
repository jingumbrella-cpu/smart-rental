<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'គណនីរបស់អ្នកមិនមានសិទ្ធិចូលប្រើប្រាស់ប្រព័ន្ធទេ។');
        }

        if (! empty($roles) && ! in_array($user->role, $roles, true)) {
            abort(403, 'អ្នកមិនមានសិទ្ធិប្រើប្រាស់មុខងារនេះទេ។');
        }

        return $next($request);
    }
}
