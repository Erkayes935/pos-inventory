<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'role' => 'nullable|in:admin,cashier',
        ]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'] ?? 'cashier',
            'verification_code' => $code,
        ]);

        Mail::raw("Halo {$user->name},\n\nKode verifikasi email akun POS & Inventory Anda adalah: {$code}\n\nTerima kasih.", function ($message) use ($user) {
            $message->to($user->email)->subject('Kode Verifikasi Email - POS & Inventory');
        });

        $token = $user->createToken('pos-auth-token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Registrasi berhasil. Kode verifikasi dikirim ke email.',
            'data' => [
                'user' => $user,
                'token' => $token,
            ]
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Kredensial yang diberikan salah.'],
            ]);
        }

        $token = $user->createToken('pos-auth-token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Login berhasil',
            'data' => [
                'user' => $user,
                'token' => $token,
            ]
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Logout berhasil'
        ]);
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Password saat ini tidak sesuai.'
            ], 422);
        }

        $user->update([
            'password' => Hash::make($validated['new_password']),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Password berhasil diperbarui!'
        ]);
    }

    public function sendVerificationCode(Request $request)
    {
        $user = $request->user();

        if ($user->email_verified_at) {
            return response()->json([
                'status' => 'error',
                'message' => 'Email Anda sudah terverifikasi sebelumnya.'
            ], 400);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $user->update(['verification_code' => $code]);

        Mail::raw("Halo {$user->name},\n\nKode verifikasi email akun POS & Inventory Anda adalah: {$code}\n\nTerima kasih.", function ($message) use ($user) {
            $message->to($user->email)->subject('Kode Verifikasi Email - POS & Inventory');
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Kode verifikasi 6-digit telah dikirim (cek storage/logs/laravel.log).'
        ]);
    }

    public function verifyEmail(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|size:6',
        ]);

        $user = $request->user();

        if ($user->email_verified_at) {
            return response()->json([
                'status' => 'error',
                'message' => 'Email sudah terverifikasi.'
            ], 400);
        }

        if ($user->verification_code !== $validated['code']) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode verifikasi salah.'
            ], 422);
        }

        $user->update([
            'email_verified_at' => now(),
            'verification_code' => null,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Email berhasil diverifikasi!',
            'data' => $user->fresh()
        ]);
    }
}
