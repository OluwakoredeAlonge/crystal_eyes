<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Used for both registering a patient and editing one (PATCH => fields optional). */
class PatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $req = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'name' => [$req, 'string', 'max:120'],
            'dob' => [$req, 'date', 'before_or_equal:today'],
            'sex' => [$req, 'in:M,F,O'],
            'phone' => [$req, 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'nextOfKin' => ['nullable', 'string', 'max:255'],
            'insurance' => ['nullable', 'string', 'max:120'],
            'allergies' => ['sometimes', 'array', 'max:30'],
            'allergies.*' => ['string', 'max:80'],
            'systemic' => ['sometimes', 'array', 'max:30'],
            'systemic.*' => ['string', 'max:80'],
            'ocularHistory' => ['sometimes', 'array', 'max:30'],
            'ocularHistory.*' => ['string', 'max:80'],
            'familyHistory' => ['sometimes', 'array', 'max:30'],
            'familyHistory.*' => ['string', 'max:80'],
            'currentMeds' => ['sometimes', 'array', 'max:40'],
            'currentMeds.*' => ['string', 'max:160'],
            'wearsGlasses' => ['sometimes', 'boolean'],
            'contactLenses' => ['sometimes', 'boolean'],
        ];
    }

    /** camelCase API payload -> snake_case model attributes. */
    public function attributesForModel(): array
    {
        $map = [
            'name' => 'name', 'dob' => 'dob', 'sex' => 'sex', 'phone' => 'phone', 'address' => 'address',
            'occupation' => 'occupation', 'nextOfKin' => 'next_of_kin', 'insurance' => 'insurance',
            'allergies' => 'allergies', 'systemic' => 'systemic', 'ocularHistory' => 'ocular_history',
            'familyHistory' => 'family_history', 'currentMeds' => 'current_meds',
            'wearsGlasses' => 'wears_glasses', 'contactLenses' => 'contact_lenses',
        ];
        $v = $this->validated();
        $out = [];
        foreach ($map as $api => $col) {
            if (array_key_exists($api, $v)) {
                $out[$col] = $v[$api];
            }
        }

        return $out;
    }
}
