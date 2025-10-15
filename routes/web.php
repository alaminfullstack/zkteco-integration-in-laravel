<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ReportsController;
use Illuminate\Support\Facades\Route;

// Attendance routes
Route::prefix('attendance')->name('attendance.')->group(function () {
    // Dashboard
    Route::get('/', [AttendanceController::class, 'index'])->name('index');
    
    // Device operations
    Route::post('/test-connection', [AttendanceController::class, 'testConnection'])->name('test-connection');
    Route::get('/device-info', [AttendanceController::class, 'deviceInfo'])->name('device-info');
    
    // Sync operations
    Route::post('/sync-users', [AttendanceController::class, 'syncUsers'])->name('sync-users');
    Route::post('/sync-attendance', [AttendanceController::class, 'syncAttendance'])->name('sync-attendance');
    Route::post('/clear-attendance', [AttendanceController::class, 'clearAttendance'])->name('clear-attendance');
    
    // Reports
    Route::get('/employee/{id}', [AttendanceController::class, 'employeeReport'])->name('employee-report');
    Route::get('/export', [AttendanceController::class, 'export'])->name('export');
});

// Employee routes
Route::prefix('employees')->name('employees.')->group(function () {
    Route::get('/', [EmployeeController::class, 'index'])->name('index');
    Route::get('/{id}', [EmployeeController::class, 'show'])->name('show');
    Route::put('/{id}', [EmployeeController::class, 'update'])->name('update');
    Route::delete('/{id}', [EmployeeController::class, 'destroy'])->name('destroy');
    Route::get('/{id}/summary', [EmployeeController::class, 'attendanceSummary'])->name('summary');
    Route::get('/{id}/export', [EmployeeController::class, 'exportAttendance'])->name('export');
});

// Reports routes
Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('/daily', [ReportsController::class, 'dailyReport'])->name('daily');
    Route::get('/monthly', [ReportsController::class, 'monthlyReport'])->name('monthly');
    Route::get('/late-arrivals', [ReportsController::class, 'lateArrivals'])->name('late-arrivals');
    Route::get('/department', [ReportsController::class, 'departmentReport'])->name('department');
    
    // Export routes
    Route::get('/export/daily', [ReportsController::class, 'exportDaily'])->name('export.daily');
    Route::get('/export/monthly', [ReportsController::class, 'exportMonthly'])->name('export.monthly');
});