<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\GpsLocationController;
use App\Http\Controllers\TripRouteController;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Vehicle API resource routes
Route::apiResource('vehicles', VehicleController::class);

// Employee API resource routes
Route::post('/employees/login', [EmployeeController::class, 'login']);
Route::apiResource('employees', EmployeeController::class);
// Reservation API resource routes
Route::apiResource('reservations', ReservationController::class);
// Admin actions
Route::post('/reservations/{id}/approve', [ReservationController::class, 'approve']);
Route::post('/reservations/{id}/reject', [ReservationController::class, 'reject']);
Route::post('/reservations/{id}/return', [ReservationController::class, 'returnVehicle']);
// Calendar route
Route::get('/reservations/calendar', [ReservationController::class, 'calendar']);
// Maintenance API resource routes
Route::apiResource('maintenances', MaintenanceController::class);
// GPS Location API resource routes
Route::apiResource('gps-locations', GpsLocationController::class);
Route::get('/gps-locations/reservation/{reservation_id}', [GpsLocationController::class, 'getByReservation']);
Route::get('/gps-locations/latest/position', [GpsLocationController::class, 'getLatestPosition']);
Route::get('/gps-locations/trip/{reservation_id}/stats', [GpsLocationController::class, 'getTripStats']);
Route::post('/gps/calculate-route', [GpsLocationController::class, 'calculateRoute']);
// 🚗 Real-time tracking
Route::get('/gps-locations/vehicle/{vehicle_id}/current', [GpsLocationController::class, 'getCurrentPosition']);
Route::get('/gps-locations/reservation/{reservation_id}/compare', [GpsLocationController::class, 'compareDistance']);

// Trip Routes API
Route::apiResource('trip-routes', TripRouteController::class);
Route::post('/trip-routes/{tripRoute}/start', [TripRouteController::class, 'startTrip']);
Route::post('/trip-routes/{tripRoute}/complete', [TripRouteController::class, 'completeTrip']);
// Dashboard API routes
Route::get('/dashboard', [DashboardController::class, 'index']);
Route::get('/dashboard/employee/{employee_id}', [DashboardController::class, 'employeeDashboard']);

Route::get('/notifications/{employee_id}', [NotificationController::class, 'getEmployeeNotifications']);
Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);