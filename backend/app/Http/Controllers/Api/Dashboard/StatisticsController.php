<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * How the user's villain did over the last twelve months, the current one
 * included: page views, reviews and messages per month.
 */
class StatisticsController extends Controller
{
    /** How many months the statistics cover, the current one included. */
    private const MONTHS = 12;

    /**
     * "months" lists the months oldest first, as "Y-m"; each series has one
     * count per month, in the same order, zero when nothing happened.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $villain = $request->user()->villain;
        $since = Carbon::now()->startOfMonth()->subMonths(self::MONTHS - 1);

        $months = [];
        for ($month = $since->copy(); count($months) < self::MONTHS; $month->addMonth()) {
            $months[] = $month->format('Y-m');
        }

        return response()->json([
            'data' => [
                'months' => $months,
                'views' => $this->perMonth($villain->views(), $since, $months),
                'reviews' => $this->perMonth($villain->reviews(), $since, $months),
                'messages' => $this->perMonth($villain->messages(), $since, $months),
            ],
        ]);
    }

    /**
     * How many of the records were created in each of the months, grouped by
     * the database.
     *
     * @param  array<int, string>  $months
     * @return array<int, int>
     */
    private function perMonth(HasMany $records, Carbon $since, array $months): array
    {
        $counts = $records
            ->where('created_at', '>=', $since)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as total")
            ->groupBy('month')
            ->pluck('total', 'month');

        return array_map(fn (string $month) => (int) ($counts[$month] ?? 0), $months);
    }
}
