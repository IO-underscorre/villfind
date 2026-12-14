<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The dashboard pages about a villain (messages, reviews, statistics,
 * sponsorships) need the user to have one. Without it the SPA gets a 404 it
 * can tell apart, and sends the user to create their villain; a villain an
 * administrator hid answers 403 instead, since it cannot be run nor replaced.
 *
 * The controllers behind it reach records only through the user's villain
 * ($villain->messages() and so on): another villain's record answers 404, so
 * ownership needs no separate check.
 */
class EnsureUserHasVillain
{
    /**
     * Answers 403 with reason "villain-hidden" or 404 with reason
     * "no-villain", or lets the request through.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->villainHiddenByAdmin()) {
            return response()->json([
                'message' => __('An administrator hid your villain from Villfind.'),
                'reason' => 'villain-hidden',
            ], Response::HTTP_FORBIDDEN);
        }

        if (! $request->user()?->villain) {
            return response()->json([
                'message' => __('You have no villain yet: create it first.'),
                'reason' => 'no-villain',
            ], Response::HTTP_NOT_FOUND);
        }

        return $next($request);
    }
}
