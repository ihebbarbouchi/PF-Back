<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(Request $request) {
        $data = $request->validate([
            'first_name'       => 'required|string',
            'last_name'        => 'required|string',
            'email'            => 'required|email|unique:users',
            'password'         => 'required|min:8',
            'role'             => 'sometimes|in:student,teacher,super-admin',
            'phone'            => 'nullable|string',
            'city'             => 'nullable|string',
            'country'          => 'nullable|string',
            'current_position' => 'nullable|string',
            'institution'      => 'nullable|string',
            'cv'               => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'motivation'       => 'nullable|file|mimes:pdf,doc,docx|max:5120',
        ]);

        $userData = [
            'name'             => $data['first_name'] . ' ' . $data['last_name'],
            'first_name'       => $data['first_name'],
            'last_name'        => $data['last_name'],
            'email'            => $data['email'],
            'password'         => bcrypt($data['password']),
            'role'             => $data['role'] ?? 'student',
            'status'           => ($data['role'] ?? 'student') === 'teacher' ? 'pending' : 'active',
            'phone'            => $data['phone'] ?? null,
            'city'             => $data['city'] ?? null,
            'country'          => $data['country'] ?? null,
            'current_position' => $data['current_position'] ?? null,
            'institution'      => $data['institution'] ?? null,
        ];

        if ($request->hasFile('cv')) {
            $userData['cv_path'] = $request->file('cv')->store('cvs', 'public');
        }
        if ($request->hasFile('motivation')) {
            $userData['motivation_path'] = $request->file('motivation')->store('motivations', 'public');
        }

        $user = User::create($userData);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user'  => $user,
            'token' => $token
        ], 201);
    }

    public function completeProfile(Request $request) {
        $user = $request->user();
        
        $data = $request->validate([
            'phone'            => 'nullable|string',
            'city'             => 'nullable|string',
            'country'          => 'nullable|string',
            'current_position' => 'nullable|string',
            'institution'      => 'nullable|string',
            'cv'               => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'motivation'       => 'nullable|file|mimes:pdf,doc,docx|max:5120',
        ]);

        $updateData = [
            'phone'            => $data['phone'] ?? $user->phone,
            'city'             => $data['city'] ?? $user->city,
            'country'          => $data['country'] ?? $user->country,
            'current_position' => $data['current_position'] ?? $user->current_position,
            'institution'      => $data['institution'] ?? $user->institution,
        ];

        if ($request->hasFile('cv')) {
            $updateData['cv_path'] = $request->file('cv')->store('cvs', 'public');
        }
        if ($request->hasFile('motivation')) {
            $updateData['motivation_path'] = $request->file('motivation')->store('motivations', 'public');
        }

        $user->update($updateData);

        return response()->json(['message' => 'Profile completed successfully', 'user' => $user]);
    }

    public function login(Request $request) {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $user  = Auth::user();
        $user->tokens()->delete(); // Revoke all previous tokens for single session security
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json(['user' => $user, 'token' => $token]);
    }

    public function me(Request $request) {
        return response()->json($request->user());
    }

    public function logout(Request $request) {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out']);
    }
}
