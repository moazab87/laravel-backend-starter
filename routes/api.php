<?php

declare(strict_types=1);

use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
Route::patch('/tasks/{task}', [TaskController::class, 'update'])->where('task', '[1-9][0-9]{0,17}')->name('tasks.update');
Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->where('task', '[1-9][0-9]{0,17}')->name('tasks.destroy');
