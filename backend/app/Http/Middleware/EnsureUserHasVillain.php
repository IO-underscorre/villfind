<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The dashboard pages about a villain (messages, reviews, statistics,
 * sponsorships) need the user to have one. Without it the SPA gets a 404 it
 * can tell apart, and sends the user to create their villain.
 *
 * The controllers behind it reach records only through the user's villain
 * ($villain->messages() and so on): another villain's record answers 404, so
 * ownership needs no separate check.
 */
class EnsureUserHasVillain
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->villain) {
            return response()->json([
                'message' => 'You have no villain yet: create it first.',
                'reason' => 'no-villain',
            ], Response::HTTP_NOT_FOUND);
        }

        return $next($request);
    }
}
