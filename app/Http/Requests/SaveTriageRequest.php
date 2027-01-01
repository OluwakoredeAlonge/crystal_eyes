<?php

namespace App\Http\Requests;

use App\Models\Visit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveTriageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isNurse() ?? false;
    }

    public function rules(): array
    {
        $finish = $this->boolean('finish');
        $str = fn (int $max = 60) => ['nullable', 'string', 'max:'.$max];
        $eyes = fn (string $k, array $rules) => [
            "$k.OD" => $rules, "$k.OS" => $rules,
        ];

        return array_merge([
            'finish' => ['sometimes', 'boolean'],
            'chiefComplaint' => [$finish ? 'required' : 'nullable', 'string', 'max:2000'],
            'complaintTags' => ['nullable', 'array', 'max:30'],
            'complaintTags.*' => ['string', 'max:80'],
            'onset' => ['nullable', Rule::in(['Sudden', 'Gradual', 'Intermittent', 'Since birth'])],
            'duration' => $str(60),
            'laterality' => ['nullable', Rule::in(['OD', 'OS', 'OU'])],
            'pain' => ['required', 'integer', 'between:0,10'],
            'symptoms' => ['nullable', 'array', 'max:30'],
            'symptoms.*' => ['string', 'max:80'],
            'redFlags' => ['nullable', 'array', 'max:20'],
            'redFlags.*' => ['string', 'max:120'],
            'priority' => ['required', Rule::in(Visit::PRIORITIES)],
            'vitals.bp' => ['nullable', 'regex:/^\d{2,3}\/\d{2,3}$/'],
            'vitals.pulse' => ['nullable', 'numeric', 'between:20,250'],
            'vitals.temp' => ['nullable', 'numeric', 'between:30,45'],
            'vitals.spo2' => ['nullable', 'numeric', 'between:50,100'],
            'vitals.rbs' => ['nullable', 'numeric', 'between:0,60'],
            'vitals.weight' => ['nullable', 'numeric', 'between:1,400'],
            'iopMethod' => $str(40),
            'iopTime' => ['nullable', 'date_format:H:i'],
            'rapd' => ['required', Rule::in(['none', 'OD', 'OS'])],
            'eom' => $str(60),
            'notes' => $str(2000),
        ],
            $eyes('iop', ['nullable', 'numeric', 'between:0,80']),
            [
                'va.OD.scDist' => $str(12), 'va.OD.ccDist' => $str(12), 'va.OD.ph' => $str(12), 'va.OD.nearSc' => $str(12), 'va.OD.nearCc' => $str(12),
                'va.OS.scDist' => $str(12), 'va.OS.ccDist' => $str(12), 'va.OS.ph' => $str(12), 'va.OS.nearSc' => $str(12), 'va.OS.nearCc' => $str(12),
                'pupils.OD.size' => ['nullable', 'numeric', 'between:1,10'], 'pupils.OS.size' => ['nullable', 'numeric', 'between:1,10'],
                'pupils.OD.reaction' => $str(20), 'pupils.OS.reaction' => $str(20),
            ],
            $eyes('colorVision', $str(40)),
            $eyes('confrontation', $str(40)),
            $eyes('amsler', $str(40)),
            [
                'autoref.OD.sph' => ['nullable', 'numeric', 'between:-30,30'], 'autoref.OS.sph' => ['nullable', 'numeric', 'between:-30,30'],
                'autoref.OD.cyl' => ['nullable', 'numeric', 'between:-15,15'], 'autoref.OS.cyl' => ['nullable', 'numeric', 'between:-15,15'],
                'autoref.OD.axis' => ['nullable', 'integer', 'between:0,180'], 'autoref.OS.axis' => ['nullable', 'integer', 'between:0,180'],
                'kerato.OD.k1' => ['nullable', 'numeric', 'between:30,60'], 'kerato.OS.k1' => ['nullable', 'numeric', 'between:30,60'],
                'kerato.OD.k2' => ['nullable', 'numeric', 'between:30,60'], 'kerato.OS.k2' => ['nullable', 'numeric', 'between:30,60'],
                'kerato.OD.axis' => ['nullable', 'integer', 'between:0,180'], 'kerato.OS.axis' => ['nullable', 'integer', 'between:0,180'],
            ],
        );
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if (! $this->boolean('finish')) {
                return;
            }
            foreach (['OD', 'OS'] as $e) {
                if (! $this->input("va.$e.scDist") && ! $this->input("va.$e.ccDist")) {
                    $v->errors()->add("va.$e", "Visual acuity for $e is required to complete triage.");
                }
            }
        }];
    }
}
