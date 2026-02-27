<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /**
     * Get all users.
     */
    public function users()
    {
        $users = User::orderBy('created_at', 'desc')->get();
        return response()->json($users);
    }

    /**
     * Get all teacher applications/accounts.
     */
    public function pendingTeachers()
    {
        // Return all teachers so the admin can filter by status (pending, active, rejected)
        $teachers = User::where('role', 'teacher')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return response()->json($teachers);
    }

    /**
     * Approve a teacher.
     */
    public function approveTeacher($id)
    {
        $user = User::findOrFail($id);
        $user->status = 'active';
        $user->save();

        return response()->json(['message' => 'Teacher approved successfully']);
    }

    /**
     * Reject a teacher.
     */
    public function rejectTeacher($id)
    {
        $user = User::findOrFail($id);
        $user->status = 'rejected';
        $user->save();

        return response()->json(['message' => 'Teacher rejected']);
    }

    /**
     * Reset teacher status to pending.
     */
    public function resetTeacher($id)
    {
        $user = User::findOrFail($id);
        $user->status = 'pending';
        $user->save();

        return response()->json(['message' => 'Teacher status reset to pending']);
    }
}
