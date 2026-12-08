<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Rules\AccountPassword;
use App\Rules\ContactPhone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller {
    /**
     * Registro de usuario
     */
    public function register(Request $request) {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', new AccountPassword, 'confirmed'],
            'phone'    => ['bail', 'nullable', 'string', 'max:50', new ContactPhone]
        ]);

        return DB::transaction(function () use ($validated) {
            $user = User::create([
                'name'     => $validated['name'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'phone'    => $validated['phone'] ?? null,
                'role'     => 3 // usuario por defecto
            ]);

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Usuario registrado correctamente',
                'user'    => $user,
                'token'   => $token
            ], 201);
        });
    }

    /**
     * Login
     */
    public function login(Request $request) {
        $validated = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required']
        ]);

        return DB::transaction(function () use ($validated) {
            // Serializa la emisión de tokens con la deshabilitación de la cuenta.
            $user = User::where('email', $validated['email'])->lockForUpdate()->first();

            if (!$user || !Hash::check($validated['password'], $user->password)) {
                throw ValidationException::withMessages([
                    'email' => ['Credenciales incorrectas']
                ]);
            }

            if (!$user->is_enabled) {
                throw ValidationException::withMessages([
                    'email' => ['Tu cuenta está deshabilitada']
                ]);
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Login exitoso',
                'user'    => $user,
                'token'   => $token
            ]);
        });
    }

    /**
     * Logout
     */
    public function logout(Request $request) {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout exitoso'
        ]);
    }

    /**
     * Usuario autenticado
     */
    public function me(Request $request) {
        return response()->json($request->user());
    }
}
