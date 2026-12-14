<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MessageRequest;
use App\Http\Resources\ReviewResource;
use App\Mail\UserContacted;
use App\Models\Message;
use App\Models\Rating;
use App\Models\Service;
use App\Models\Skill;
use App\Models\Universe;
use App\Models\View;
use App\Models\Villain;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * The public API of the showcase, open to anyone without an account: the
 * villains, the lists the search filters by, the profile pages and the contact
 * form. Hidden villains are left out everywhere by Villain's soft deletes.
 *
 * Most answers carry a "success" flag next to the data, which the front end
 * does not need: it reads the HTTP status.
 */
class PageController extends Controller
{
    /**
     * The villains by name, twelve a page, with their skills, universe,
     * services and ratings.
     */
    public function index()
    {
        $villains = Villain::orderBy('name')->with('skills', 'universe', 'services', 'ratings')->paginate(12);

        $success = true;

        return response()->json(compact('success', 'villains'));
    }

    /**
     * Every skill by name, for the filters and the villain form.
     */
    public function allSkills()
    {
        $skills = Skill::orderBy('name')->get();

        if ($skills) {
            $success = true;
        } else {
            $success = false;
        }

        return response()->json(compact('success', 'skills'));
    }

    /**
     * Every service by name, for the filters and the villain form.
     */
    public function allServices()
    {
        $services = Service::orderBy('name')->get();

        if ($services) {
            $success = true;
        } else {
            $success = false;
        }

        return response()->json(compact('success', 'services'));
    }

    /**
     * Every universe by name, for the filters and the villain form.
     */
    public function allUniverses()
    {
        $universes = Universe::orderBy('name')->get();

        if ($universes) {
            $success = true;
        } else {
            $success = false;
        }

        return response()->json(compact('success', 'universes'));
    }

    /**
     * The most reviews any villain on the showcase has, the top of the
     * search's "minimum reviews" filter. Null when there are none.
     */
    public function maxPossibleReviews()
    {
        $max_possible_reviews = DB::table('rating_villain')
            ->join('villains', 'villains.id', '=', 'rating_villain.villain_id')
            ->whereNull('villains.deleted_at')
            ->select(DB::raw('COUNT(*) as rating_count'))
            ->groupBy('villain_id')
            ->orderByDesc('rating_count')
            ->limit(1)
            ->value('rating_count');

        return response()->json(compact('max_possible_reviews'));
    }

    /**
     * The highest star value, the top of the search's rating filter.
     */
    public function maxRatingValue()
    {
        $max_rating_value = Rating::max('value');

        return response()->json(compact('max_rating_value'));
    }

    /**
     * The villains with a sponsorship still running, for the home page, with
     * their ratings and services. "success" is false when there are none.
     */
    public function villainsSponsored()
    {

        $villains = Villain::whereHas('sponsorships', function ($query) {
            $query->where('expiration_date', '>', Carbon::now());
        })->with(['ratings', 'services'])->get();

        if ($villains->isNotEmpty()) {
            $success = true;
        } else {
            $success = false;
            $villains = [];
        }

        return response()->json(compact('success', 'villains'));
    }

    /**
     * The search: villains by universe, skill, service, minimum average stars
     * ("rating") and minimum number of reviews, each filter optional. Those
     * with a sponsorship still running come first, then by name.
     */
    public function listByFilters(Request $request)
    {
        $query = Villain::with('ratings', 'universe', 'skills', 'services')
            ->leftJoin('sponsorship_villain', 'villains.id', '=', 'sponsorship_villain.villain_id')
            ->select('villains.*')
            ->addSelect(DB::raw('MAX(CASE WHEN sponsorship_villain.expiration_date > NOW() THEN 1 ELSE 0 END) as active_sponsorship'))
            ->groupBy('villains.id')
            ->orderByDesc('active_sponsorship')
            ->orderBy('name', 'asc');

        if ($request->has('universe_id')) {
            $universe_id = $request->input('universe_id');

            $query->where('universe_id', $universe_id);
        }

        if ($request->has('skill_id')) {
            $skill_id = $request->input('skill_id');

            $query->whereHas('skills', function ($q) use ($skill_id) {
                $q->where('id', $skill_id);
            });
        }

        if ($request->has('service_id')) {
            $service_id = $request->input('service_id');

            $query->whereHas('services', function ($q) use ($service_id) {
                $q->where('id', $service_id);
            });
        }

        if ($request->has('rating')) {
            $avg_rating = $request->input('rating');

            $query->leftJoin('rating_villain', 'villains.id', '=', 'rating_villain.villain_id')
                ->leftJoin('ratings', 'rating_villain.rating_id', '=', 'ratings.id')
                ->addSelect(DB::raw('AVG(ratings.value) as weighted_average_rating'))
                ->groupBy('villains.id')
                ->having('weighted_average_rating', '>=', $avg_rating);
        }

        if ($request->has('min_reviews')) {
            $min_reviews = $request->input('min_reviews');

            $query->whereHas('ratings', function ($q) use ($min_reviews) {
                $q->select('villain_id')
                    ->groupBy('villain_id')
                    ->havingRaw('COUNT(*) >= ?', [$min_reviews]);
            });
        }

        $villains = $query->get();

        $maxReviews = Villain::withCount('ratings')
            ->orderBy('ratings_count', 'desc')
            ->first()
            ->ratings_count ?? 0;

        $success = $villains->isNotEmpty();

        return response()->json(compact('success', 'villains'));
    }

    /**
     * A villain's public page, with its reviews from the newest under
     * "reviews". Counts one view per visitor and day. An unknown or hidden
     * villain is a 404.
     */
    public function villainBySlug(string $slug, Request $request)
    {
        $villain = Villain::where('slug', $slug)->with('skills', 'universe', 'services')->first();

        abort_unless($villain, 404, __('Villain not found.'));

        $visitor_ip = $request->ip();
        $exists = View::where('visitor_ip', $visitor_ip)->where('villain_id', $villain->id)
            ->where('created_at', '>', now()->startOfDay())->exists();

        if (! $exists) {
            $view = new View;
            $view->villain_id = $villain->id;
            $view->visitor_ip = $visitor_ip;
            $view->save();
        }

        $reviews = ReviewResource::collection(
            $villain->reviews()->with('rating', 'user')->latest()->latest('id')->get()
        );

        $success = true;

        return response()->json(compact('success', 'villain', 'reviews'));
    }

    /**
     * Store a visitor's message from the contact form and email it to the
     * villain's owner.
     */
    public function storeMessage(MessageRequest $request)
    {
        $new_mess = Message::create($request->validated());

        // Notify the user who owns the villain (villain ids are not user ids),
        // in the language their account keeps
        $owner = Villain::findOrFail($new_mess->villain_id)->user;

        Mail::to($owner)->send(new UserContacted($new_mess));

        return response()->json(['message' => __('Message saved successfully!'), 'data' => $new_mess], 201);
    }
}
