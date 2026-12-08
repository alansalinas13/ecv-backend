<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Support\Carbon;

class DoctorController extends Controller {
    private const PROFILE_RELATIONS = ['user:id,name,email,is_enabled', 'city', 'hospital'];
    private const AVAILABLE_DAYS_RULES = [
        'available_days' => ['sometimes', 'required', 'array', 'list', 'min:1', 'max:7'],
        'available_days.*' => ['required', 'integer:strict', 'between:1,7', 'distinct'],
    ];
    private const AVAILABLE_DAYS_MESSAGES = [
        'available_days.required' => 'Selecciona al menos un día de atención.',
        'available_days.array' => 'Los días de atención deben enviarse como una lista.',
        'available_days.list' => 'Los días de atención deben enviarse como una lista.',
        'available_days.min' => 'Selecciona al menos un día de atención.',
        'available_days.max' => 'Selecciona hasta siete días de atención.',
        'available_days.*.required' => 'Cada día de atención debe ser un número del 1 al 7.',
        'available_days.*.integer' => 'Cada día de atención debe ser un número del 1 al 7.',
        'available_days.*.between' => 'Cada día de atención debe ser un número del 1 al 7.',
        'available_days.*.distinct' => 'Selecciona cada día de atención una sola vez.',
    ];

    // Listar doctores
    public function index(Request $request) {
        return response()->json(
            Doctor::with(self::PROFILE_RELATIONS)
                ->when($request->boolean('bookable'), fn ($query) =>
                    $query->whereHas('user', fn ($user) => $user->where('is_enabled', true)))
                ->orderBy('id', 'desc')->get()
        );
    }

    public function availability(Request $request, Doctor $doctor) {
        $validated = $request->validate([
            'start' => ['required', 'date_format:Y-m-d'],
            'end' => ['required', 'date_format:Y-m-d', 'after:start'],
        ]);

        $start = Carbon::parse($validated['start'])->startOfDay();
        $end = Carbon::parse($validated['end'])->startOfDay();
        abort_if($end->gt($start->copy()->addDays(62)), 422, 'Consulta un intervalo de hasta 62 días.');

        $occupied = $doctor->appointments()
            ->where('status', '!=', 'cancelled')
            ->where('appointment_date', '>=', $start)
            ->where('appointment_date', '<', $end)
            ->orderBy('appointment_date')
            ->pluck('appointment_date');

        return response()->json([
            'available_days' => $doctor->available_days,
            'start_time' => $doctor->start_time,
            'end_time' => $doctor->end_time,
            'occupied' => $occupied,
            'accepts_appointments' => (bool) $doctor->user?->is_enabled,
        ]);
    }

    // Usuarios disponibles para crear perfil de doctor (solo admin)
    public function availableDoctorUsers() {
        $users = User::where('role', 2)
                     ->whereDoesntHave('doctor')
                     ->get(['id', 'name', 'email']);

        return response()->json($users);
    }

    // Crear doctor (solo admin)
    public function store(Request $request) {
        $validated = $request->validate([
            'user_id'     => ['required', 'exists:users,id'],
            'city_id'     => ['required', 'exists:cities,id'],
            'hospital_id' => ['required', 'exists:hospitals,id'],
            'specialty'   => ['required', 'string', 'max:255'],
            'phone'       => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'start_time'  => ['required', 'date_format:H:i'],
            'end_time'    => ['required', 'date_format:H:i', 'after:start_time'],
            ...self::AVAILABLE_DAYS_RULES,
        ], self::AVAILABLE_DAYS_MESSAGES);

        $user = User::find($validated['user_id']);

        if (!$user) {
            return response()->json([
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        if ($user->role != 2) {
            return response()->json([
                'message' => 'El usuario seleccionado no tiene rol doctor'
            ], 400);
        }

        if ($user->doctor) {
            return response()->json([
                'message' => 'Ese usuario ya tiene un perfil de doctor'
            ], 400);
        }

        $doctor = Doctor::create($validated);

        return response()->json([
            'message' => 'Doctor creado correctamente',
            'doctor'  => $doctor->load(self::PROFILE_RELATIONS),
        ], 201);
    }

    // Ver doctor
    public function show($id) {
        $doctor = Doctor::with(self::PROFILE_RELATIONS)->find($id);

        if (!$doctor) {
            return response()->json([
                'message' => 'Doctor no encontrado'
            ], 404);
        }

        return response()->json($doctor);
    }

    // Actualizar doctor
    public function update(Request $request, $id) {
        $doctor = Doctor::find($id);

        if (!$doctor) {
            return response()->json([
                'message' => 'Doctor no encontrado'
            ], 404);
        }

        $user = $request->user();

        $isAdmin = $user->role == 1;
        $isOwnerDoctor = $user->role == 2 && $doctor->user_id === $user->id;

        if (!$isAdmin && !$isOwnerDoctor) {
            return response()->json([
                'message' => 'No autorizado para editar este perfil'
            ], 403);
        }

        $validated = $request->validate([
            'city_id'     => ['required', 'exists:cities,id'],
            'hospital_id' => ['required', 'exists:hospitals,id'],
            'specialty'   => ['required', 'string', 'max:255'],
            'phone'       => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'start_time'  => ['required', 'date_format:H:i'],
            'end_time'    => ['required', 'date_format:H:i', 'after:start_time'],
            ...self::AVAILABLE_DAYS_RULES,
        ], self::AVAILABLE_DAYS_MESSAGES);

        $doctor->update($validated);

        return response()->json([
            'message' => 'Doctor actualizado correctamente',
            'doctor'  => $doctor->fresh()->load(self::PROFILE_RELATIONS),
        ]);
    }

    // Eliminar doctor (solo admin)
    public function destroy($id) {
        $doctor = Doctor::find($id);

        if (!$doctor) {
            return response()->json([
                'message' => 'Doctor no encontrado'
            ], 404);
        }

        $doctor->delete();

        return response()->json([
            'message' => 'Doctor eliminado correctamente'
        ]);
    }
}
