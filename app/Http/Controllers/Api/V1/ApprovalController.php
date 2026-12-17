<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApprovalLog;
use App\Models\User;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    /**
     * Pending approval items: email, newsletter, purchase_order, price_change, deletion.
     */
    public function index(Request $request)
    {
        $query = ApprovalLog::with(['requestedBy', 'approvedBy']);

        if ($request->has('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        } else {
            $query->where('status', 'pending');
        }

        $approvals = $query->orderBy('created_at', 'desc')->paginate(25);

        return response()->json($approvals);
    }

    /**
     * Approve/reject (Admin only).
     */
    public function update(Request $request, ApprovalLog $approval)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
            'rejection_reason' => 'nullable|string',
        ]);

        $approval->update([
            'status' => $request->input('status'),
            'approved_by' => auth()->id(),
            'approved_at' => $request->input('status') === 'approved' ? now() : null,
            'rejection_reason' => $request->input('status') === 'rejected' ? $request->input('rejection_reason') : null,
        ]);

        return response()->json($approval->fresh()->load(['requestedBy', 'approvedBy']));
    }
}
