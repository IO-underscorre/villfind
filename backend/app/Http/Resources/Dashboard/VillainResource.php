<?php

namespace App\Http\Resources\Dashboard;

use App\Models\Villain;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The user's villain, as the dashboard shows and edits it. Every field is
 * listed on purpose (see UserResource).
 *
 * @mixin Villain
 */
class VillainResource extends JsonResource
{
    /**
     * The villain with what the form needs: the ids of its universe, skills and
     * services, and the phone split in two.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'universe' => ['id' => $this->universe->id, 'name' => $this->universe->name],
            'skills' => $this->skills->map(fn ($skill) => ['id' => $skill->id, 'name' => $skill->name])->values(),
            'services' => $this->services->map(fn ($service) => ['id' => $service->id, 'name' => $service->name])->values(),
            // Stored as "+39 3331234567": split for the form's two fields
            'phone' => $this->phone ? [
                'country_code' => strtok($this->phone, ' '),
                'number' => (string) strtok(''),
            ] : null,
            'contact_email' => $this->contact_email,
            'image_url' => $this->image_url,
            'cv_url' => $this->cv_url,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
