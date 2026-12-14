<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\SponsorshipOrderResource;
use App\Models\Sponsorship;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * Following sponsorships: every order, newest first, of visible and hidden
 * villains alike, with what was earned in all. Orders are only read here:
 * refunds go through Stripe's dashboard.
 */
class SponsorshipController extends Controller
{
    /** Orders per page of the list. */
    private const PER_PAGE = 20;

    /**
     * "summary" counts every order, not only the page's: how many there are,
     * what they earned and how many sponsorships run now.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        // Both keys empty themselves when their villain or plan is deleted for
        // good: such an order is still listed
        $orders = DB::table('sponsorship_villain')
            ->leftJoin('villains', 'villains.id', '=', 'sponsorship_villain.villain_id')
            ->leftJoin('sponsorships', 'sponsorships.id', '=', 'sponsorship_villain.sponsorship_id')
            ->select([
                'sponsorship_villain.*',
                'villains.name as villain_name',
                'villains.slug as villain_slug',
                'villains.deleted_at as villain_deleted_at',
                'sponsorships.name as plan',
            ])
            ->orderByDesc('sponsorship_villain.created_at')
            ->orderByDesc('sponsorship_villain.id')
            ->paginate(self::PER_PAGE);

        return SponsorshipOrderResource::collection($orders)->additional([
            'summary' => [
                'orders' => DB::table('sponsorship_villain')->count(),
                'revenue' => number_format((float) DB::table('sponsorship_villain')->sum('purchase_price'), 2, '.', ''),
                'currency' => Sponsorship::currency(),
                'active' => DB::table('sponsorship_villain')
                    ->where('expiration_date', '>', now())
                    ->distinct()
                    ->count('villain_id'),
            ],
        ]);
    }
}
