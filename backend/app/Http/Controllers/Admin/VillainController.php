<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SaveVillain;
use App\Functions\Helper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\VillainRequest;
use App\Models\Service;
use App\Models\Skill;
use App\Models\Universe;
use App\Models\Villain;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VillainController extends Controller
{
    /**
     * Display the user's villain profile.
     */
    public function index()
    {
        $villain = $this->userVillain();

        if ($villain) {
            $average_rating = DB::table('rating_villain')
                ->join('ratings', 'rating_villain.rating_id', '=', 'ratings.id')
                ->where('rating_villain.villain_id', $villain->id)
                ->select(DB::raw('AVG(ratings.value) as average_rating'))
                ->value('average_rating');
            $average_rating_icons = Helper::iconifyRating($average_rating);

            return view('admin.villains.index', compact('villain', 'average_rating', 'average_rating_icons'));
        }

        return redirect()->route('admin.villains.create')->with('error', 'You need to become a Villain first');
    }

    /**
     * Show the form to create a villain profile: one per user.
     */
    public function create()
    {
        if ($this->userVillain()) {
            return redirect()->route('admin.villains.index');
        }

        return view('admin.villains.create', $this->formOptions());
    }

    /**
     * Store the user's villain profile: one per user.
     */
    public function store(VillainRequest $request, SaveVillain $save)
    {
        if ($this->userVillain()) {
            return redirect()->route('admin.villains.index')->with('error', 'You already have a Villain profile.');
        }

        $villain = new Villain;
        $villain->user_id = Auth::id();
        $save->handle($villain, $request->validated());

        return redirect()->route('admin.villains.index')->with('success', 'Villain created successfully!');
    }

    /**
     * Show the form for editing the user's own villain.
     */
    public function edit(Villain $villain)
    {
        if (! $this->owns($villain)) {
            return redirect()->route('admin.villains.index')->with('error', 'You cannot edit this Villain');
        }

        return view('admin.villains.edit', ['villain' => $villain, ...$this->formOptions()]);
    }

    /**
     * Update the user's own villain.
     */
    public function update(VillainRequest $request, Villain $villain, SaveVillain $save)
    {
        if (! $this->owns($villain)) {
            return redirect()->route('admin.villains.index')->with('error', 'You cannot edit this Villain');
        }

        $save->handle($villain, $request->validated(), [
            'image' => $request->boolean('image_delete'),
            'cv' => $request->boolean('cv_delete'),
        ]);

        return redirect()->route('admin.villains.index');
    }

    /**
     * Delete the user's own villain.
     */
    public function destroy(Villain $villain)
    {
        if (! $this->owns($villain)) {
            return redirect()->route('admin.villains.index')->with('error', 'You cannot delete this Villain.');
        }

        $villain->delete();

        return redirect()->route('admin.villains.create')->with('success', 'Villain deleted successfully!');
    }

    private function userVillain(): ?Villain
    {
        return Villain::where('user_id', Auth::id())->first();
    }

    private function owns(Villain $villain): bool
    {
        return (int) $villain->user_id === Auth::id();
    }

    private function formOptions(): array
    {
        return [
            'universes' => Universe::orderBy('name')->get(),
            'services' => Service::orderBy('name')->get(),
            'skills' => Skill::orderBy('name')->get(),
        ];
    }
}
