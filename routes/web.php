<?php

use App\Http\Controllers\PayrollController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});


Route::post('api/payroll/{empId}', [PayrollController::class, 'process']);