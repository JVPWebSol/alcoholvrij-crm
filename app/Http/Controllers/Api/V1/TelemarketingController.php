<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Prospect;
use App\Models\Task;
use Illuminate\Http\Request;

class TelemarketingController extends Controller
{
    /**
     * Prioritized prospects for calling.
     */
    public function bellist(Request $request)
    {
        $query = Prospect::where('pipeline_status', '!=', 'won')
            ->where('pipeline_status', '!=', 'lost')
            ->orderBy('score', 'desc')
            ->orderBy('updated_at', 'asc');

        if ($request->has('target_group')) {
            $query->where('target_group', $request->input('target_group'));
        }
        if ($request->has('min_score')) {
            $query->where('score', '>=', (int) $request->input('min_score'));
        }
        if ($request->has('responsible_sales')) {
            $query->where('responsible_sales', $request->input('responsible_sales'));
        }

        $prospects = $query->limit(100)->get();

        return response()->json([
            'prospects' => $prospects,
            'count' => $prospects->count(),
        ]);
    }

    /**
     * Log call outcome.
     */
    public function logCall(Request $request)
    {
        $request->validate([
            'prospect_id' => 'required|exists:prospects,id',
            'outcome' => 'required|in:no_answer,voicemail,connected,not_interested,callback_requested,appointment_booked',
            'notes' => 'nullable|string',
            'call_duration' => 'nullable|integer',
            'called_at' => 'nullable|date',
        ]);

        $prospect = Prospect::find($request->input('prospect_id'));

        // Append call result to history
        $callResults = $prospect->call_results ?? [];
        $callResults[] = [
            'outcome' => $request->input('outcome'),
            'notes' => $request->input('notes'),
            'call_duration' => $request->input('call_duration'),
            'called_at' => $request->input('called_at') ?? now()->toDateTimeString(),
        ];
        $prospect->update(['call_results' => $callResults]);

        // Update pipeline status based on outcome
        $outcome = $request->input('outcome');
        if ($outcome === 'appointment_booked') {
            $prospect->update(['pipeline_status' => 'appointment']);
        } elseif ($outcome === 'not_interested') {
            $prospect->update(['pipeline_status' => 'lost']);
        } elseif ($outcome === 'connected') {
            $prospect->update(['pipeline_status' => 'called']);
        }

        // Create follow-up task if callback requested
        if ($outcome === 'callback_requested') {
            Task::create([
                'title' => 'Callback: ' . $prospect->name,
                'description' => $request->input('notes', ''),
                'type' => 'prospecting',
                'status' => 'open',
                'assigned_to' => $prospect->responsible_sales,
                'prospect_id' => $prospect->id,
                'due_at' => now()->addDays(1),
            ]);
        }

        return response()->json([
            'message' => 'Call logged.',
            'prospect' => $prospect->fresh(),
        ]);
    }
}
