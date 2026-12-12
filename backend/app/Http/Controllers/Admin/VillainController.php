<?php

namespace App\Http\Controllers\Admin;

use App\Functions\Helper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VillainRequest;
use App\Models\Service;
use App\Models\Skill;
use App\Models\Universe;
use App\Models\Villain;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
    public function store(VillainRequest $request)
    {
        if ($this->userVillain()) {
            return redirect()->route('admin.villains.index')->with('error', 'You already have a Villain profile.');
        }

        $villain = new Villain([
            'name' => $request->validated('name'),
            'slug' => Helper::generateSlug($request->validated('name'), Villain::class),
            'universe_id' => $request->validated('universe_id'),
            'phone' => $this->phone($request),
            'contact_email' => $request->validated('contact_email'),
        ]);
        $villain->user_id = Auth::id();
        $this->storeUploads($request, $villain);
        $villain->save();

        $villain->skills()->sync($request->validated('skills', []));
        $villain->services()->sync($request->validated('services', []));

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
    public function update(VillainRequest $request, Villain $villain)
    {
        if (! $this->owns($villain)) {
            return redirect()->route('admin.villains.index')->with('error', 'You cannot edit this Villain');
        }

        $name = $request->validated('name');

        // Keep the slug, and the showcase URL, unless the name changes
        if ($name !== $villain->name) {
            $villain->slug = Helper::generateSlug($name, Villain::class);
        }

        $villain->name = $name;
        $villain->universe_id = $request->validated('universe_id');
        $villain->phone = $this->phone($request);
        $villain->contact_email = $request->validated('contact_email');
        $this->storeUploads($request, $villain);
        $villain->save();

        $villain->skills()->sync($request->validated('skills', []));
        $villain->services()->sync($request->validated('services', []));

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

    private function phone(VillainRequest $request): ?string
    {
        $phone = $request->validated('phone');
        $countryCode = $request->validated('country_code');

        return $phone && $countryCode ? Helper::formatInternationalPhone($countryCode, $phone) : null;
    }

    /**
     * Replace or remove the image and the CV, as the form asks.
     */
    private function storeUploads(VillainRequest $request, Villain $villain): void
    {
        foreach (['image' => 'uploads/images', 'cv' => 'uploads/cvs'] as $field => $folder) {
            if (! $request->hasFile($field) && ! $request->boolean($field.'_delete')) {
                continue;
            }

            if ($villain->{$field}) {
                Storage::delete($villain->{$field});
            }

            $villain->{$field} = $request->hasFile($field)
                ? asset('storage/'.Storage::disk('public')->put($folder, $request->file($field)))
                : null;
        }
    }
}
