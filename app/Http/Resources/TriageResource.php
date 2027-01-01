<?php

namespace App\Http\Resources;

use App\Support\Blank;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Triage */
class TriageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $d = Blank::triage();

        return [
            'chiefComplaint' => $this->chief_complaint ?? '',
            'complaintTags' => $this->complaint_tags ?? [],
            'onset' => $this->onset ?? '',
            'duration' => $this->duration ?? '',
            'laterality' => $this->laterality ?? '',
            'pain' => (int) $this->pain,
            'symptoms' => $this->symptoms ?? [],
            'redFlags' => $this->red_flags ?? [],
            'priority' => $this->priority,
            'vitals' => Blank::fill($d['vitals'], $this->vitals),
            'va' => Blank::fill($d['va'], $this->va),
            'iop' => ['OD' => Blank::num($this->iop_od), 'OS' => Blank::num($this->iop_os)],
            'iopMethod' => $this->iop_method ?? '',
            'iopTime' => $this->iop_time ?? '',
            'pupils' => Blank::fill($d['pupils'], $this->pupils),
            'rapd' => $this->rapd ?? 'none',
            'colorVision' => Blank::fill($d['colorVision'], $this->color_vision),
            'eom' => $this->eom ?? '',
            'confrontation' => Blank::fill($d['confrontation'], $this->confrontation),
            'autoref' => Blank::fill($d['autoref'], $this->autoref),
            'kerato' => Blank::fill($d['kerato'], $this->kerato),
            'amsler' => Blank::fill($d['amsler'], $this->amsler),
            'notes' => $this->notes ?? '',
            'nurse' => $this->nurse?->name ?? '',
            'completedAt' => $this->completed_at?->toIso8601String(),
        ];
    }
}
