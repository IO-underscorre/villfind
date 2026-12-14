<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AccountResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * The accounts, for administrators to grant and revoke the administrator
 * role. Deleted accounts are left out. An administrator never changes their
 * own role, so the site is never left without one by mistake.
 */
class AccountController extends Controller
{
    /** Accounts per page of the list. */
    private const PER_PAGE = 20;

    /**
     * Administrators first, then by name. "search" matches the name or the
     * email; "admins" set to 1 lists only administrators.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'admins' => 'nullable|boolean',
        ]);

        $accounts = User::query()
            ->with('villain')
            ->when($validated['search'] ?? null, fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($request->boolean('admins'), fn (Builder $query) => $query->where('is_admin', true))
            ->orderByDesc('is_admin')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        return AccountResource::collection($accounts);
    }

    /**
     * Grant ("admin": true) or revoke ("admin": false) the role.
     */
    public function updateRole(Request $request, int $account): AccountResource
    {
        $validated = $request->validate([
            'admin' => 'required|boolean',
        ]);

        $account = User::with('villain')->findOrFail($account);
        abort_if($account->is($request->user()), Response::HTTP_CONFLICT, __('You cannot change your own role.'));

        $account->forceFill(['is_admin' => $validated['admin']])->save();

        // Who changed whose role stays on record
        Log::notice('Administrator role '.($validated['admin'] ? 'granted' : 'revoked'), [
            'account' => $account->id,
            'by' => $request->user()->id,
        ]);

        return new AccountResource($account);
    }
}
