<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class StaffController extends Controller
{
    public function doctors(): JsonResponse
    {
        return response()->json(
            User::where('role', User::ROLE_DOCTOR)->orderBy('name')->get(['id', 'name', 'title'])
        );
    }
}
