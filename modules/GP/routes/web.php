<?php

use App\Modules\GP\Http\Controllers\GpDoctorController;
use App\Modules\GP\Http\Controllers\PharmacistController;
use Illuminate\Support\Facades\Route;

/*
| GP module routes. The file declares its own group; ModuleServiceProvider
| only loads it while the module is enabled. Route names match what the
| blades already use.
*/

Route::middleware(['web', 'clinical', 'module.enabled:gp'])
    ->prefix('clinical')->name('clinical.')
    ->group(function () {
        // Pharmacist
        Route::get('/{unitView}/pharmacist/queue',                    [PharmacistController::class, 'queue'])          ->name('pharmacist.queue');
        Route::get('/{unitView}/pharmacist/search',                   [PharmacistController::class, 'searchPatient'])  ->name('pharmacist.search');
        Route::get('/{unitView}/pharmacist/alerts',                   [PharmacistController::class, 'stockAlerts'])    ->name('pharmacist.alerts');
        Route::get('/{unitView}/pharmacist/visit/{visit}',            [PharmacistController::class, 'visitDetail'])    ->name('pharmacist.visit-detail');
        Route::post('/{unitView}/pharmacist/visit/{visit}/dispense',  [PharmacistController::class, 'dispense'])       ->name('pharmacist.dispense');
        Route::get('/{unitView}/pharmacist/stock',                    [PharmacistController::class, 'stockIndex'])     ->name('pharmacist.stock.index');
        Route::post('/{unitView}/pharmacist/stock',                   [PharmacistController::class, 'stockStore'])     ->name('pharmacist.stock.store');
        Route::patch('/{unitView}/pharmacist/stock/{stock}/oos',      [PharmacistController::class, 'stockToggleOos']) ->name('pharmacist.stock.toggle-oos');
        Route::patch('/{unitView}/pharmacist/stock/{stock}/restock',  [PharmacistController::class, 'stockRestock'])   ->name('pharmacist.stock.restock');
        Route::delete('/{unitView}/pharmacist/stock/{stock}',         [PharmacistController::class, 'stockDestroy'])   ->name('pharmacist.stock.destroy');
        Route::get('/{unitView}/pharmacist/log',                      [PharmacistController::class, 'stockLog'])       ->name('pharmacist.log');

        // MO observer dashboard
        Route::get('/{unitView}/gp-doctor/summary',    [GpDoctorController::class, 'summary'])    ->name('gp-doctor.summary');
        Route::get('/{unitView}/gp-doctor/stock',      [GpDoctorController::class, 'stock'])      ->name('gp-doctor.stock');
        Route::get('/{unitView}/gp-doctor/dispensing', [GpDoctorController::class, 'dispensing']) ->name('gp-doctor.dispensing');
        Route::get('/{unitView}/gp-doctor/log',        [GpDoctorController::class, 'log'])        ->name('gp-doctor.log');
    });
