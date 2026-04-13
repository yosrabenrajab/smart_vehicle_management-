<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Notification;
use App\Models\Employee;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    // 📌 GET /api/reservations - with optional search/filter
    public function index(Request $request)
    {
        $query = Reservation::with('vehicle', 'employee');

        // 🔍 Search by mission (partial match)
        if ($request->has('mission') && $request->mission) {
            $query->where('mission', 'like', '%' . $request->mission . '%');
        }

        // 🔍 Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // 🔍 Filter by employee
        if ($request->has('employee_id') && $request->employee_id) {
            $query->where('employee_id', $request->employee_id);
        }

        // 🔍 Filter by vehicle
        if ($request->has('vehicle_id') && $request->vehicle_id) {
            $query->where('vehicle_id', $request->vehicle_id);
        }

        // 🔍 Filter by date range
        if ($request->has('date_debut') && $request->date_debut) {
            $query->where('date_debut', '>=', $request->date_debut);
        }
        if ($request->has('date_fin') && $request->date_fin) {
            $query->where('date_fin', '<=', $request->date_fin);
        }

        // 🔍 Global search (searches in mission, vehicle info, employee name)
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('mission', 'like', '%' . $search . '%')
                  ->orWhereHas('vehicle', function($vq) use ($search) {
                      $vq->where('marque', 'like', '%' . $search . '%')
                         ->orWhere('modele', 'like', '%' . $search . '%')
                         ->orWhere('matricule', 'like', '%' . $search . '%');
                  })
                  ->orWhereHas('employee', function($eq) use ($search) {
                      $eq->where('nom', 'like', '%' . $search . '%')
                         ->orWhere('email', 'like', '%' . $search . '%');
                  });
            });
        }

        $reservations = $query->orderBy('created_at', 'desc')->get();
        return response()->json($reservations);
    }

    // 📌 POST /api/reservations (Employee)
    public function store(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'date_debut' => 'required|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'mission' => 'required|string',
            'destination' => 'nullable|string',
            'start_lat' => 'nullable|numeric|between:-90,90',
            'start_lng' => 'nullable|numeric|between:-180,180',
            'end_lat' => 'nullable|numeric|between:-90,90',
            'end_lng' => 'nullable|numeric|between:-180,180',
            'estimated_distance' => 'nullable|numeric|min:0',
            'estimated_duration' => 'nullable|integer|min:0',
        ]);

        $reservation = Reservation::create([
            'employee_id' => $request->employee_id,
            'vehicle_id' => $request->vehicle_id,
            'date_debut' => $request->date_debut,
            'date_fin' => $request->date_fin,
            'mission' => $request->mission,
            'destination' => $request->destination,
            'start_lat' => $request->start_lat,
            'start_lng' => $request->start_lng,
            'end_lat' => $request->end_lat,
            'end_lng' => $request->end_lng,
            'estimated_distance' => $request->estimated_distance,
            'estimated_duration' => $request->estimated_duration,
            'status' => 'pending',
        ]);

        // 🔔 Notification pour tous les admins
        $employee = Employee::find($request->employee_id);
        $admins = Employee::where('role', 'admin')->get();

        foreach ($admins as $admin) {
            Notification::create([
                'employee_id' => $admin->id,
                'message' => '📋 Nouvelle demande de ' . $employee->nom . ' : ' . $request->mission,
                'link' => '/reservations'
            ]);
        }

        return response()->json($reservation->load('vehicle', 'employee'), 201);
    }

    // 📌 GET /api/reservations/{id}
    public function show(Reservation $reservation)
    {
        $reservation->load('vehicle', 'employee');
        return response()->json($reservation);
    }

    // 📌 PUT /api/reservations/{id}
    public function update(Request $request, Reservation $reservation)
    {
        $request->validate([
            'date_debut' => 'sometimes|required|date',
            'date_fin' => 'sometimes|required|date|after_or_equal:date_debut',
            'mission' => 'sometimes|required|string',
        ]);

        // ❗ ما نخليوش employee يبدل status ولا vehicle
        $reservation->update($request->only([
            'date_debut',
            'date_fin',
            'mission'
        ]));

        return response()->json($reservation);
    }

    // 📌 DELETE /api/reservations/{id}
    public function destroy(Reservation $reservation)
    {
        $reservation->delete();
        return response()->json(null, 204);
    }

    // ==============================
    // 🔥 ADMIN ACTIONS
    // ==============================

    // ✅ APPROVE + affect vehicle + auto update status
    public function approve(Request $request, $id)
    {
        Log::info('APPROVE METHOD CALLED for reservation ' . $id);
        
        $reservation = Reservation::findOrFail($id);
        $vehicle_id = $request->vehicle_id;
        $start = $reservation->date_debut;
        $end = $reservation->date_fin;
        
        Log::info('Approving reservation ' . $id . ' with vehicle ' . $vehicle_id);
        Log::info('Current status: ' . $reservation->status);
        
        // 🔍 Check for conflicts if date_fin exists
        if ($end !== null) {
            $exists = Reservation::where('vehicle_id', $vehicle_id)
                ->where('id', '!=', $id)
                ->where('status', '!=', 'rejected')
                ->where(function ($query) use ($start, $end) {
                    $query->where('date_debut', '<=', $end)
                          ->where('date_fin', '>=', $start);
                })
                ->exists();

            if ($exists) {
                Log::info('CONFLICT: Vehicle ' . $vehicle_id . ' already reserved between ' . $start . ' and ' . $end);
                return response()->json([
                    'error' => 'Vehicle already reserved in this period'
                ], 400);
            }
            Log::info('No conflict found for vehicle ' . $vehicle_id);
        } else {
            Log::info('No date_fin set, skipping conflict check');
        }

        // ✅ approve reservation
        $reservation->vehicle_id = $vehicle_id;
        $reservation->status = 'approved';
        $reservation->save();
        
        Log::info('Reservation ' . $id . ' approved! New status: ' . $reservation->fresh()->status);

        // 🔄 Auto Update Vehicle Status
        $vehicle = $reservation->vehicle;
        if ($vehicle) {
            $vehicle->statut = 'Affecté';
            $vehicle->save();
            Log::info('Vehicle ' . $vehicle_id . ' status updated to Affecté');
        }

        // 🔔 Create notification for employee with vehicle details
        $vehicleInfo = $vehicle ? ($vehicle->marque . ' ' . $vehicle->modele . ' (' . $vehicle->matricule . ')') : 'Non assigné';
        Notification::create([
            'employee_id' => $reservation->employee_id,
            'message' => '✅ Votre réservation a été approuvée ! Véhicule assigné: ' . $vehicleInfo,
            'link' => '/reservations'
        ]);

        return response()->json([
            'message' => 'Reservation approved successfully & vehicle assigned',
            'reservation' => $reservation->load('vehicle', 'employee')
        ]);
    }

   // ❌ REJECT + release vehicle if needed
    public function reject($id)
    {
    $reservation = Reservation::findOrFail($id);

    $reservation->status = 'rejected';
    $reservation->save();

    // 🔄 Release vehicle if it was assigned
    if ($reservation->vehicle) {
        $vehicle = $reservation->vehicle;
        // فقط إذا كانت السيارة كانت Affecté لهذه الحجز
        if ($vehicle->statut === 'Affecté') {
            $vehicle->statut = 'Disponible';
            $vehicle->save();
        }
    }

    // 🔔 Create notification
    Notification::create([
        'employee_id' => $reservation->employee_id,
        'message' => 'Votre réservation a été refusée ❌'
    ]);

    return response()->json([
        'message' => 'Reservation rejected & vehicle released'
    ]);
}

// 🔹 GET /api/reservations/calendar
    public function calendar()
    {
        // نجيب الحجوزات المعتمدة فقط
        $reservations = Reservation::where('status', 'approved')->with('vehicle')->get();

        // نحولهم لصيغة FullCalendar
        $events = $reservations->map(function($res) {
            return [
                'title' => $res->mission . ' - ' . $res->vehicle->marque . ' ' . $res->vehicle->modele,
                'start' => $res->date_debut->format('Y-m-d'),
                'end' => $res->date_fin->format('Y-m-d'), // FullCalendar تستعمل end date exclusive
            ];
        });
        return response()->json($events);
    }

    // 🔄 RETURN VEHICLE - employee returns vehicle after use
    public function returnVehicle(Request $request, $id)
    {
        $request->validate([
            'km_fin' => 'nullable|integer|min:0',
        ]);

        $reservation = Reservation::findOrFail($id);

        // Update km_fin if provided (GPS calculated)
        if ($request->has('km_fin') && $request->km_fin !== null) {
            $reservation->km_fin = $request->km_fin;
        }

        // Mark reservation as completed
        $reservation->status = 'completed';
        $reservation->date_fin = now();
        $reservation->save();

        // Release vehicle - change status to Disponible
        if ($reservation->vehicle) {
            $vehicle = $reservation->vehicle;
            $vehicle->statut = 'Disponible';
            $vehicle->save();
        }

        // 🔔 Notify all admins about vehicle return
        $admins = Employee::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            Notification::create([
                'employee_id' => $admin->id,
                'message' => '🚗 Véhicule ' . $reservation->vehicle->marque . ' ' . $reservation->vehicle->modele . ' retourné par ' . $reservation->employee->nom,
                'link' => '/reservations'
            ]);
        }

        return response()->json([
            'message' => 'Vehicle returned successfully',
            'reservation' => $reservation->load('vehicle', 'employee')
        ]);
    }
}