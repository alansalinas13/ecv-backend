<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PatientDisabledNotification;
use App\Rules\AccountPassword;
use App\Rules\ContactPhone;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

class UserController extends Controller {
    // Listar usuarios
    public function index() {
        $users = User::orderBy('id', 'desc')->get();

        return response()->json($users);
    }

    // Ver usuario
    public function show($id) {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        return response()->json($user);
    }

    // Crear usuario
    public function store(Request $request) {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', new AccountPassword, 'confirmed'],
            'role'     => ['required', 'integer', 'in:1,2,3'],
            'phone'    => ['bail', 'nullable', 'string', 'max:50', new ContactPhone],
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'     => $validated['role'],
            'phone'    => $validated['phone'] ?? null,
        ]);

        return response()->json([
            'message' => 'Usuario creado correctamente',
            'user'    => $user,
        ], 201);
    }

    // Actualizar usuario
    public function update(Request $request, $id) {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role'     => ['required', 'integer', 'in:1,2,3'],
            'password' => ['nullable', new AccountPassword, 'confirmed'],
            'phone'    => ['bail', 'nullable', 'string', 'max:50', new ContactPhone],
        ]);

        $data = [
            'name'  => $validated['name'],
            'email' => $validated['email'],
            'role'  => $validated['role'],
            'phone' => $validated['phone'] ?? null,
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return response()->json([
            'message' => 'Usuario actualizado correctamente',
            'user'    => $user,
        ]);
    }

    public function disablePreview($id) {
        $user = User::find($id);
        abort_unless($user, 404, 'Usuario no encontrado');
        $appointments = $this->upcomingAppointments($user);

        return response()->json([
            'review' => $this->appointmentReview($appointments),
            'appointments' => $appointments->map(fn ($appointment) => [
                'id' => $appointment->id,
                'appointment_date' => $appointment->appointment_date,
                'status' => $appointment->status,
                'doctor_name' => $appointment->doctor?->user?->name,
            ]),
        ]);
    }

    public function updateStatus(Request $request, $id) {
        $validated = $request->validate([
            'is_enabled' => ['required', 'boolean'],
            'appointment_review' => ['nullable', 'string', 'size:64'],
        ]);

        return $this->setEnabled($request, $id, (bool) $validated['is_enabled'], $validated['appointment_review'] ?? null);
    }

    // Compatibilidad para clientes que todavía usan DELETE.
    public function disable(Request $request, $id) {
        return $this->setEnabled($request, $id, false);
    }

    private function setEnabled(Request $request, $id, bool $enabled, ?string $review = null) {
        [$user, $appointments] = DB::transaction(function () use ($request, $id, $enabled, $review) {
            $user = User::lockForUpdate()->find($id);
            abort_unless($user, 404, 'Usuario no encontrado');
            abort_if(!$enabled && $request->user()->id === $user->id, 400, 'No puedes deshabilitar tu propio usuario');

            $appointments = new Collection;
            if (!$enabled && $user->is_enabled) {
                $appointments = $this->upcomingAppointments($user);
                abort_if(
                    $review !== $this->appointmentReview($appointments),
                    409,
                    'Revisa las citas vigentes antes de confirmar la deshabilitación.'
                );
            }

            if ($user->is_enabled !== $enabled) {
                // Coordina el cambio con las reservas que bloquean el perfil del doctor.
                $user->doctor()->lockForUpdate()->get(['id']);
            }
            $user->is_enabled = $enabled;
            $user->save();

            if (!$enabled) {
                $user->tokens()->delete();
            }

            return [$user, $appointments];
        });

        $failed = 0;
        foreach ($appointments->groupBy('doctor.user_id') as $doctorAppointments) {
            $recipient = $doctorAppointments->first()->doctor?->user;

            if (!$recipient?->email) {
                $failed++;
                continue;
            }

            try {
                $recipient->notify(new PatientDisabledNotification($doctorAppointments->modelKeys()));
            }
            catch (Throwable) {
                $failed++;
                Log::warning('No se pudo avisar a un doctor sobre una cuenta deshabilitada.');
            }
        }

        return response()->json([
            'message' => $enabled ? 'Usuario habilitado correctamente' : 'Usuario deshabilitado correctamente',
            'user' => $user,
            'failed_notifications' => $failed,
        ]);
    }

    private function upcomingAppointments(User $user): Collection {
        return $user->appointments()
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('appointment_date', '>=', now())
            ->with('doctor.user:id,name,email')
            ->orderBy('appointment_date')
            ->orderBy('id')
            ->get();
    }

    private function appointmentReview(Collection $appointments): ?string {
        if ($appointments->isEmpty()) {
            return null;
        }

        return hash('sha256', $appointments->map(fn ($appointment) => [
            $appointment->id, $appointment->doctor_id, $appointment->appointment_date, $appointment->status,
        ])->toJson());
    }
}
