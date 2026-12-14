<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\VillainResource;
use App\Models\Villain;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Moderating villains: every villain, hidden or not, which an administrator
 * hides from the showcase and brings back. A villain its owner deleted, or
 * whose account is deleted, stays as its owner left it.
 */
class VillainController extends Controller
{
    /** Villains per page of the list. */
    private const PER_PAGE = 20;

    /**
     * By name. "search" matches the villain's name or its owner's name or
     * email; "status" is visible, hidden or all (the default).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:all,visible,hidden',
        ]);

        $villains = Villain::withTrashed()
            ->with(['user' => fn ($query) => $query->withTrashed()])
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => match ($status) {
                'visible' => $query->withoutTrashed(),
                'hidden' => $query->onlyTrashed(),
                default => $query,
            })
            ->when($validated['search'] ?? null, function (Builder $query, string $search) {
                $query->where(fn (Builder $query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $owner) => $owner->withTrashed()
                        ->where(fn (Builder $owner) => $owner
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"))));
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        return VillainResource::collection($villains);
    }

    /**
     * Take the villain off the showcase. Its owner keeps the account, but
     * cannot run the villain nor create another (see EnsureUserHasVillain).
     */
    public function hide(int $villain): VillainResource
    {
        $villain = Villain::findOrFail($villain);

        // A soft delete writes only deleted_at: the mark is saved first
        DB::transaction(function () use ($villain) {
            $villain->forceFill(['hidden_by_admin_at' => now()])->save();
            $villain->delete();
        });

        return $this->resource($villain);
    }

    /**
     * Bring back a villain an administrator hid. A villain its owner deleted,
     * or whose account is deleted, is not brought back.
     */
    public function restore(int $villain): VillainResource
    {
        $villain = Villain::onlyTrashed()->with(['user' => fn ($query) => $query->withTrashed()])->findOrFail($villain);

        abort_unless($villain->hidden_by_admin_at, Response::HTTP_CONFLICT, __('Its owner deleted this villain.'));
        abort_if($villain->user?->trashed(), Response::HTTP_CONFLICT, __('Its owner deleted their account.'));

        $villain->forceFill(['hidden_by_admin_at' => null]);
        $villain->restore();

        return $this->resource($villain);
    }

    /**
     * The villain with its owner, also when the account is deleted.
     */
    private function resource(Villain $villain): VillainResource
    {
        return new VillainResource($villain->load(['user' => fn ($query) => $query->withTrashed()]));
    }
}
