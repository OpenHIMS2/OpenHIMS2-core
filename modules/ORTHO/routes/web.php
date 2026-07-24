<?php

use App\Modules\ORTHO\Http\Controllers\OrthoController;
use App\Modules\ORTHO\Http\Controllers\OrthoReportController;
use Illuminate\Support\Facades\Route;

/*
| ORTHO module routes. The file declares its own groups so it can register
| both clinical pages and a /reports print route; ModuleServiceProvider only
| loads it while the module is enabled.
*/

Route::middleware(['web', 'clinical', 'module.enabled:ortho'])
    ->prefix('clinical')->name('clinical.')
    ->group(function () {
        Route::get('/{unitView}/ortho/cases',                            [OrthoController::class, 'caseList'])       ->name('ortho.cases');
        Route::get('/{unitView}/ortho/statistics',                       [OrthoController::class, 'statistics'])     ->name('ortho.statistics');
        Route::get('/{unitView}/ortho/patient-search',                   [OrthoController::class, 'patientSearch'])  ->name('ortho.patient-search');
        Route::get('/{unitView}/ortho/reg-no',                           [OrthoController::class, 'regNo'])          ->name('ortho.reg-no');
        Route::post('/{unitView}/ortho/cases',                           [OrthoController::class, 'store'])          ->name('ortho.store');
        Route::get('/{unitView}/ortho/case/{surgeryCase}',               [OrthoController::class, 'show'])           ->name('ortho.case');
        Route::get('/{unitView}/ortho/case/{surgeryCase}/edit',          [OrthoController::class, 'edit'])           ->name('ortho.edit');
        Route::patch('/{unitView}/ortho/case/{surgeryCase}',             [OrthoController::class, 'update'])         ->name('ortho.update');
        Route::delete('/{unitView}/ortho/case/{surgeryCase}',            [OrthoController::class, 'destroy'])        ->name('ortho.destroy');
        Route::post('/{unitView}/ortho/case/{surgeryCase}/surgery',      [OrthoController::class, 'surgeryStatus'])  ->name('ortho.surgery');
        Route::post('/{unitView}/ortho/case/{surgeryCase}/postpone',     [OrthoController::class, 'postpone'])       ->name('ortho.postpone');
        Route::delete('/{unitView}/ortho/case/{surgeryCase}/postpone/{index}', [OrthoController::class, 'removePostponement'])->name('ortho.postpone.remove');
        Route::post('/{unitView}/ortho/case/{surgeryCase}/referrals',    [OrthoController::class, 'updateReferrals'])->name('ortho.referrals');
    });

Route::middleware(['web', 'auth', 'module.enabled:ortho'])
    ->prefix('reports')->name('reports.')
    ->group(function () {
        Route::get('/monthly-ortho', [OrthoReportController::class, 'monthlyOrtho'])->name('monthly-ortho');
    });
