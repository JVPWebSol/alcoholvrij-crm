<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Http\Request;

class ProspectController extends Controller
{
    /**
     * Scored, filterable prospect list.
     */
    public function index(Request $request)
    {
        $query = Prospect::with('responsibleSales');

        if ($request->has('status')) {
            $query->where('pipeline_status', $request->input('status'));
        }
        if ($request->has('target_group')) {
            $query->where('target_group', $request->input('target_group'));
        }
        if ($request->has('min_score')) {
            $query->where('score', '>=', (int) $request->input('min_score'));
        }
        if ($request->has('responsible_sales')) {
            $query->where('responsible_sales', $request->input('responsible_sales'));
        }

        $prospects = $query->orderBy('score', 'desc')->paginate(25);

        return response()->json($prospects);
    }

    /**
     * Full prospect details + enrichment + call history.
     */
    public function show(Prospect $prospect)
    {
        $prospect->load('responsibleSales', 'appointments', 'tasks');

        return response()->json($prospect);
    }

    /**
     * Status transitions: new → called → appointment → proposal → won/lost + custom.
     */
    public function update(Request $request, Prospect $prospect)
    {
        $request->validate([
            'pipeline_status' => 'sometimes|string',
            'score' => 'sometimes|integer|min:0|max:100',
            'responsible_sales' => 'sometimes|exists:users,id',
            'call_results' => 'sometimes|array',
            'enrichment' => 'sometimes|array',
        ]);

        $prospect->update($request->only([
            'pipeline_status', 'score', 'responsible_sales', 'call_results', 'enrichment',
        ]));

        return response()->json($prospect->fresh());
    }

    /**
     * Create a new prospect from external lead generation agent.
     * Accepts text or voice-derived lead data and stores it in the DB.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'source' => 'nullable|string|max:100',
            'score' => 'nullable|integer|min:0|max:100',
            'pipeline_status' => 'nullable|string|max:50',
            'target_group' => 'nullable|string|max:100',
            'call_results' => 'nullable|array',
            'responsible_sales' => 'nullable|exists:users,id',
            'enrichment' => 'nullable|array',
            'is_converted_to_client' => 'nullable|boolean',
        ]);

        $prospect = Prospect::create($validated);

        return response()->json($prospect->load('responsibleSales'), 201);
    }
}
