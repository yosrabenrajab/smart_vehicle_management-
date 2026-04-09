<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Notification;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    // 📌 GET /api/reservations
    public function index()
    {
        $reservations = Reservation::with('vehicle', 'employee')->get();
        return response()->json($reservations);
    }

    // 📌 POST /api/reservations (Employee)
    public function store(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'mission' => 'required|string',
        ]);

        $reservation = Reservation::create([
            'employee_id' => $request->employee_id,
            'date_debut' => $request->date_debut,
            'date_fin' => $request->date_fin,
            'mission' => $request->mission,
            'status' => 'pending', // 👈 important
        ]);

        return response()->json($reservation, 201);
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
    $reservation = Reservation::findOrFail($id);

    $request->validate([
        'vehicle_id' => 'required|exists:vehicles,id',
    ]);

    $vehicle_id = $request->vehicle_id;
    $start = $reservation->date_debut;
    $end = $reservation->date_fin;

    // 🔥 check overlap (double booking)
    $exists = Reservation::where('vehicle_id', $vehicle_id)
        ->where('status', 'approved')
        ->where(function ($query) use ($start, $end) {
            $query->where('date_debut', '<=', $end)
                  ->where('date_fin', '>=', $start);
        })
        ->exists();

    if ($exists) {
        return response()->json([
            'error' => 'Vehicle already reserved in this period'
        ], 400);
    }

    // ✅ approve reservation
    $reservation->vehicle_id = $vehicle_id;
    $reservation->status = 'approved';
    $reservation->save();

    // 🔄 Auto Update Vehicle Status
    $vehicle = $reservation->vehicle;
    $vehicle->statut = 'réservé';
    $vehicle->save();

    // 🔔 Create notification
    Notification::create([
        'employee_id' => $reservation->employee_id,
        'message' => 'Votre réservation a été approuvée ✅'
    ]);

    return response()->json([
        'message' => 'Reservation approved successfully & vehicle status updated',
        'reservation' => $reservation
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
        // فقط إذا كانت السيارة كانت réservée لهذه الحجز
        if ($vehicle->statut === 'réservé') {
            $vehicle->statut = 'disponible';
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
}