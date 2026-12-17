<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Prospect;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    /**
     * Filterable appointments by date, sales_rep, status.
     */
    public function index(Request $request)
    {
        $query = Appointment::with(['client', 'prospect', 'salesRep']);

        if ($request->has('date')) {
            $query->whereDate('starts_at', $request->input('date'));
        }
        if ($request->has('from')) {
            $query->whereDate('starts_at', '>=', $request->input('from'));
        }
        if ($request->has('to')) {
            $query->whereDate('starts_at', '<=', $request->input('to'));
        }
        if ($request->has('sales_rep')) {
            $query->where('sales_rep', $request->input('sales_rep'));
        }
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->has('client_id')) {
            $query->where('client_id', $request->input('client_id'));
        }

        $appointments = $query->orderBy('starts_at')->paginate(25);

        return response()->json($appointments);
    }

    /**
     * Create CRM appointment record. Accepts optional google_event_id
     * returned by Hermes after it books in Google Calendar.
     * No external API call or conflict detection in Laravel.
     */
    public function store(Request $request)
    {
        $request->validate([
            'client_id' => 'nullable|exists:clients,id',
            'prospect_id' => 'nullable|exists:prospects,id',
            'sales_rep' => 'required|exists:users,id',
            'title' => 'required|string',
            'description' => 'nullable|string',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date',
            'status' => 'sometimes|string',
            'google_event_id' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $appointment = Appointment::create($request->all());

        // Auto-create a follow-up task
        Task::create([
            'title' => 'Follow-up: ' . $request->input('title'),
            'description' => $request->input('notes', ''),
            'type' => 'manual',
            'status' => 'open',
            'assigned_to' => $request->input('sales_rep'),
            'client_id' => $request->input('client_id'),
            'prospect_id' => $request->input('prospect_id'),
            'appointment_id' => $appointment->id,
            'due_at' => $request->input('starts_at'),
        ]);

        return response()->json($appointment->load(['client', 'prospect', 'salesRep']), 201);
    }

    /**
     * Update status, time, notes, or google_event_id when Hermes
     * reschedules/cancels.
     */
    public function update(Request $request, Appointment $appointment)
    {
        $request->validate([
            'title' => 'sometimes|string',
            'description' => 'sometimes|string',
            'starts_at' => 'sometimes|date',
            'ends_at' => 'sometimes|date',
            'status' => 'sometimes|string',
            'google_event_id' => 'sometimes|string|nullable',
            'notes' => 'sometimes|string',
        ]);

        $appointment->update($request->only([
            'title', 'description', 'starts_at', 'ends_at', 'status',
            'google_event_id', 'notes',
        ]));

        return response()->json($appointment->fresh()->load(['client', 'prospect', 'salesRep']));
    }
}
