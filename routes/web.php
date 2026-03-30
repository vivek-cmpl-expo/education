<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\EmployeeController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('employees.view'));

Route::get('/employees', fn () => view('employees.index'))->name('employees.view');

Route::get('/activities',                        [ActivityController::class, 'index'])->name('activities.index');
Route::post('/activities/{activity}/restore',    [ActivityController::class, 'restore'])->name('activities.restore');
Route::post('/activities/{activity}/revert',     [ActivityController::class, 'revert'])->name('activities.revert');

Route::prefix('api')->group(function () {
    Route::get('/activities', [ActivityController::class, 'apiIndex']);
    Route::get('/employees',               [EmployeeController::class, 'index']);
    Route::get('/employees/{employee}',    [EmployeeController::class, 'show']);
    Route::post('/employees',              [EmployeeController::class, 'store']);
    Route::put('/employees/{employee}',    [EmployeeController::class, 'update']);
    Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy']);
});
