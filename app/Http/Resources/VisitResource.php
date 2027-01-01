<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Visit */
class VisitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Clinical notes are only serialised for roles allowed to read them.
        $clinical = (bool) $request->user()?->canViewClinical();

        return [
            'id' => $this->id,
            'patientId' => $this->patient_id,
            'patient' => new PatientResource($this->whenLoaded('patient')),
            'date' => $this->visit_date->format('Y-m-d'),
            'time' => $this->visit_time,
            'type' => $this->type,
            'provider' => $this->provider?->name ?? '',
            'providerId' => $this->provider_id,
            'status' => $this->status,
            'priority' => $this->priority,
            'checkedInAt' => $this->checked_in_at?->toIso8601String(),
            'triage' => $this->when($clinical && $this->relationLoaded('triage'), fn () => $this->triage ? new TriageResource($this->triage) : null),
            'consult' => $this->when($clinical && $this->relationLoaded('consultation'), fn () => $this->consultation ? new ConsultationResource($this->consultation) : null),
        ];
    }
}
