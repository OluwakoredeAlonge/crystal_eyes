<?php

namespace App\Http\Resources;

use App\Support\Blank;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Consultation */
class ConsultationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'hpi' => $this->hpi ?? '',
            'ros' => $this->ros ?? '',
            'slit' => Blank::fill(Blank::slit(), $this->slit),
            'fundus' => Blank::fill(Blank::fundus(), $this->fundus),
            'drawings' => array_replace(Blank::eyes(''), $this->drawings ?? []),
            'refraction' => Blank::fill(Blank::refraction(), $this->refraction),
            'cycloplegic' => (bool) $this->cycloplegic,
            'diagnoses' => $this->diagnoses->map(fn ($d) => [
                'code' => $d->code, 'label' => $d->label, 'eye' => $d->eye, 'primary' => (bool) $d->is_primary,
            ])->values(),
            'meds' => $this->medications->map(fn ($m) => [
                'id' => 'm'.$m->id, 'drug' => $m->drug, 'eye' => $m->eye, 'dose' => $m->dose,
                'frequency' => $m->frequency, 'duration' => $m->duration, 'notes' => $m->notes ?? '',
                'dispensed' => $m->dispensed_at !== null,
            ])->values(),
            'orders' => $this->orders->map(fn ($o) => [
                'id' => 'o'.$o->id, 'kind' => $o->kind, 'name' => $o->name, 'eye' => $o->eye ?? '',
                'urgent' => (bool) $o->urgent, 'status' => $o->status,
            ])->values(),
            'glassesAdvice' => $this->glasses_advice ?? '',
            'plan' => $this->plan ?? '',
            'counselling' => $this->counselling ?? '',
            'followUp' => $this->follow_up ?? '',
            'doctor' => $this->doctor?->name ?? '',
            'signedAt' => $this->signed_at?->toIso8601String(),
            'amendments' => $this->amendments->map(fn ($a) => [
                'at' => $a->created_at?->toIso8601String(), 'by' => $a->user?->name, 'reason' => $a->reason,
                'originallySignedAt' => $a->originally_signed_at?->toIso8601String(),
            ])->values(),
        ];
    }
}
