<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\Client;
use App\Models\Prospect;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /**
     * Open, overdue, completed tasks with filters.
     */
    public function index(Request $request)
    {
        $query = Task::with(['assignedTo', 'client', 'prospect', 'appointment']);

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->has('assigned_to')) {
            $query->where('assigned_to', $request->input('assigned_to'));
        }
        if ($request->has('client_id')) {
            $query->where('client_id', $request->input('client_id'));
        }
        if ($request->has('created_from')) {
            $query->where('created_at', '>=', $request->input('created_from'));
        }
        if ($request->has('type')) {
            $query->where('type', $request->input('type'));
        }

        $tasks = $query->orderBy('due_at')->paginate(25);

        return response()->json($tasks);
    }

    /**
     * Create task (auto_followup, visit_report, manual, prospecting).
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'description' => 'nullable|string',
            'type' => 'sometimes|in:auto_followup,visit_report,manual,prospecting',
            'status' => 'sometimes|in:open,overdue,completed',
            'assigned_to' => 'required|exists:users,id',
            'client_id' => 'nullable|exists:clients,id',
            'prospect_id' => 'nullable|exists:prospects,id',
            'appointment_id' => 'nullable|exists:appointments,id',
            'due_at' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $task = Task::create($request->all());

        return response()->json($task->load(['assignedTo', 'client', 'prospect', 'appointment']), 201);
    }

    /**
     * Update task status.
     */
    public function update(Request $request, Task $task)
    {
        $request->validate([
            'title' => 'sometimes|string',
            'description' => 'sometimes|string',
            'type' => 'sometimes|in:auto_followup,visit_report,manual,prospecting',
            'status' => 'sometimes|in:open,overdue,completed',
            'assigned_to' => 'sometimes|exists:users,id',
            'client_id' => 'sometimes|nullable|exists:clients,id',
            'prospect_id' => 'sometimes|nullable|exists:prospects,id',
            'appointment_id' => 'sometimes|nullable|exists:appointments,id',
            'due_at' => 'sometimes|nullable|date',
            'completed_at' => 'sometimes|nullable|date',
            'notes' => 'sometimes|string',
        ]);

        $data = $request->only([
            'title', 'description', 'type', 'status', 'assigned_to', 'client_id',
            'prospect_id', 'appointment_id', 'due_at', 'completed_at', 'notes',
        ]);

        if ($request->has('status') && $request->input('status') === 'completed' && !$task->completed_at) {
            $data['completed_at'] = now();
        }

        $task->update($data);

        return response()->json($task->fresh()->load(['assignedTo', 'client', 'prospect', 'appointment']));
    }
}
