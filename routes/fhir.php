<?php

use App\Http\Controllers\Fhir\FhirController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| FHIR R4 API
|--------------------------------------------------------------------------
|
| Mounted at /fhir by the RouteServiceProvider. Read-only.
|
| Every route carries the scope it needs, so a key issued for appointments
| cannot read prescriptions. `metadata` is deliberately open: a client must be
| able to discover the server before it has a key, and it exposes no patient data.
|
*/

Route::get('metadata', [FhirController::class, 'metadata'])->name('fhir.metadata');

Route::get('Patient',                [FhirController::class, 'patients'])          ->middleware('apikey:patient.read');
Route::get('Patient/{id}',           [FhirController::class, 'patient'])           ->middleware('apikey:patient.read');
Route::get('Patient/{id}/$everything', [FhirController::class, 'patientEverything'])->middleware('apikey:patient.read');

Route::get('Encounter',              [FhirController::class, 'encounters'])        ->middleware('apikey:encounter.read');
Route::get('Encounter/{id}',         [FhirController::class, 'encounter'])         ->middleware('apikey:encounter.read');

Route::get('Condition',              [FhirController::class, 'conditions'])        ->middleware('apikey:condition.read');

Route::get('Observation',            [FhirController::class, 'observations'])      ->middleware('apikey:observation.read');

Route::get('MedicationRequest',      [FhirController::class, 'medicationRequests'])->middleware('apikey:medicationrequest.read');
Route::get('MedicationRequest/{id}', [FhirController::class, 'medicationRequest']) ->middleware('apikey:medicationrequest.read');

Route::get('AllergyIntolerance',     [FhirController::class, 'allergies'])         ->middleware('apikey:allergyintolerance.read');

Route::get('Procedure',              [FhirController::class, 'procedures'])        ->middleware('apikey:procedure.read');
Route::get('Procedure/{id}',         [FhirController::class, 'procedure'])         ->middleware('apikey:procedure.read');

Route::get('Organization',           [FhirController::class, 'organizations'])     ->middleware('apikey:organization.read');
Route::get('Organization/{id}',      [FhirController::class, 'organization'])      ->middleware('apikey:organization.read');

Route::get('Medication',             [FhirController::class, 'medications'])       ->middleware('apikey:medication.read');
