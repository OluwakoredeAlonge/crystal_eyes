<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Visit;
use Illuminate\Contracts\View\View;

/** Renders the Blade shells. All data is loaded by Alpine from the JSON API. */
class PageController extends Controller
{
    public function dashboard(): View
    {
        return view('pages.dashboard');
    }

    public function overview(): View
    {
        return view('pages.overview');
    }

    public function nursing(): View
    {
        return view('pages.nursing');
    }

    public function doctor(): View
    {
        return view('pages.doctor');
    }

    public function triage(Visit $visit): View
    {
        return view('pages.triage', ['visitId' => $visit->id]);
    }

    public function consult(Visit $visit): View
    {
        return view('pages.consult', ['visitId' => $visit->id]);
    }

    public function registration(): View
    {
        return view('pages.register');
    }

    public function schedule(): View
    {
        return view('pages.schedule');
    }

    public function patients(): View
    {
        return view('pages.patients');
    }

    public function patient(Patient $patient): View
    {
        return view('pages.patient', ['patientId' => $patient->id]);
    }

    public function visits(): View
    {
        return view('pages.visits');
    }
}
