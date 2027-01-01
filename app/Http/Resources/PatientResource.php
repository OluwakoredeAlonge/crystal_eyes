<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Patient */
class PatientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mrn' => $this->mrn,
            'name' => $this->name,
            'dob' => $this->dob?->format('Y-m-d'),
            'sex' => $this->sex,
            'phone' => $this->phone,
            'address' => $this->address ?? '',
            'occupation' => $this->occupation ?? '',
            'nextOfKin' => $this->next_of_kin ?? '',
            'insurance' => $this->insurance ?? '',
            'allergies' => $this->allergies ?? [],
            'systemic' => $this->systemic ?? [],
            'ocularHistory' => $this->ocular_history ?? [],
            'currentMeds' => $this->current_meds ?? [],
            'familyHistory' => $this->family_history ?? [],
            'wearsGlasses' => (bool) $this->wears_glasses,
            'contactLenses' => (bool) $this->contact_lenses,
            'lastVisit' => $this->when(isset($this->last_visit_date), fn () => $this->last_visit_date),
        ];
    }
}
