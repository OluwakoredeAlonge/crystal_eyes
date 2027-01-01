<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveConsultationRequest extends FormRequest
{
    public const FOLLOW_UPS = ['Same day review', '24 hours', '48 hours', '1 week', '2 weeks', '1 month', '3 months', '6 months', '12 months', 'As needed (PRN)', 'Discharged'];

    public function authorize(): bool
    {
        return $this->user()?->isDoctor() ?? false;
    }

    public function rules(): array
    {
        $finish = $this->boolean('finish');
        $text = ['nullable', 'string', 'max:5000'];
        $short = ['nullable', 'string', 'max:500'];
        $rules = [
            'finish' => ['sometimes', 'boolean'],
            'hpi' => $text, 'ros' => $text, 'plan' => $text, 'counselling' => $text,
            'glassesAdvice' => $short,
            'cycloplegic' => ['sometimes', 'boolean'],
            'followUp' => [$finish ? 'required' : 'nullable', Rule::in(self::FOLLOW_UPS)],
            'diagnoses' => [$finish ? 'required' : 'nullable', 'array', $finish ? 'min:1' : 'min:0', 'max:20'],
            'diagnoses.*.code' => ['required', 'string', 'max:12'],
            'diagnoses.*.label' => ['required', 'string', 'max:255'],
            'diagnoses.*.eye' => ['required', Rule::in(['OD', 'OS', 'OU'])],
            'diagnoses.*.primary' => ['sometimes', 'boolean'],
            'meds' => ['nullable', 'array', 'max:30'],
            'meds.*.id' => ['nullable', 'string', 'max:20'],
            'meds.*.drug' => ['required', 'string', 'max:255'],
            'meds.*.eye' => ['required', Rule::in(['OD', 'OS', 'OU', 'PO'])],
            'meds.*.dose' => ['required', 'string', 'max:255'],
            'meds.*.frequency' => ['required', 'string', 'max:30'],
            'meds.*.duration' => ['required', 'string', 'max:30'],
            'meds.*.notes' => ['nullable', 'string', 'max:255'],
            'orders' => ['nullable', 'array', 'max:40'],
            'orders.*.kind' => ['required', Rule::in(['investigation', 'procedure', 'referral'])],
            'orders.*.name' => ['required', 'string', 'max:255'],
            'orders.*.eye' => ['nullable', Rule::in(['OD', 'OS', 'OU'])],
            'orders.*.urgent' => ['sometimes', 'boolean'],
            'drawings' => ['nullable', 'array'],
            'drawings.*' => ['nullable', 'string', 'max:60000'],
        ];
        foreach (['OD', 'OS'] as $e) {
            foreach (['lids', 'conjunctiva', 'cornea', 'ac', 'iris', 'lens', 'other'] as $k) {
                $rules["slit.$e.$k"] = $short;
            }
            foreach (['media', 'disc', 'cdr', 'macula', 'vessels', 'periphery', 'other'] as $k) {
                $rules["fundus.$e.$k"] = $short;
            }
            $rules["refraction.$e.sph"] = ['nullable', 'numeric', 'between:-30,30'];
            $rules["refraction.$e.cyl"] = ['nullable', 'numeric', 'between:-15,15'];
            $rules["refraction.$e.axis"] = ['nullable', 'integer', 'between:0,180'];
            $rules["refraction.$e.add"] = ['nullable', 'string', 'max:10'];
            $rules["refraction.$e.va"] = ['nullable', 'string', 'max:12'];
        }

        return $rules;
    }
}
