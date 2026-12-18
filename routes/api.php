<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API v1 (/api/v1)
|--------------------------------------------------------------------------
| Authenticated with system API tokens created in the panel (Settings → API & webhooks).
*/

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api-token')->group(function () {
    Route::middleware('api.token:read')->group(function () {
        Route::get('users', [Api\UserController::class, 'index'])->name('users.index');
        Route::get('users/{user:id}', [Api\UserController::class, 'show'])->whereNumber('user')->name('users.show');
        Route::get('users/{user:id}/progress', [Api\UserController::class, 'progress'])->whereNumber('user')->name('users.progress');
        Route::get('courses', [Api\CourseController::class, 'index'])->name('courses.index');
        Route::get('courses/{course:id}', [Api\CourseController::class, 'show'])->whereNumber('course')->name('courses.show');
        Route::get('courses/{course:id}/enrollments', [Api\EnrollmentController::class, 'index'])->whereNumber('course')->name('enrollments.index');
        Route::get('certificates', [Api\CertificateController::class, 'index'])->name('certificates.index');
    });

    Route::middleware('api.token:write')->group(function () {
        Route::post('users', [Api\UserController::class, 'store'])->name('users.store');
        Route::post('courses/{course:id}/enrollments', [Api\EnrollmentController::class, 'store'])->whereNumber('course')->name('enrollments.store');
        Route::delete('courses/{course:id}/enrollments/{user:id}', [Api\EnrollmentController::class, 'destroy'])
            ->whereNumber(['course', 'user'])->withoutScopedBindings()->name('enrollments.destroy');
    });
});
