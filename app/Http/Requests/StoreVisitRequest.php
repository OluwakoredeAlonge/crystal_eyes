<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'patientId' => ['required', 'integer', Rule::exists('patients', 'id')->whereNull('deleted_at')],
            'providerId' => ['required', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_DOCTOR)],
            'type' => ['required', Rule::in(Visit::TYPES)],
            'priority' => ['required', Rule::in(Visit::PRIORITIES)],
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'checkIn' => ['sometimes', 'boolean'],
        ];
    }
}
