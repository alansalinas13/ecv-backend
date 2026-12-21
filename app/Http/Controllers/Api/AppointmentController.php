<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use App\Notifications\AppointmentCreatedNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AppointmentController extends Controller {
    private const MINIMUM_GAP_MINUTES = 30;

    private function visibleAppointments(User $user): Builder {
        return match ((int) $user->role) {
            1 => Appointment::query(),
            2 => Appointment::whereHas('doctor', fn ($query) => $query->where('user_id', $user->id)),
            3 => Appointment::where('user_id', $user->id),
            default => abort(403, 'No autorizado'),
        };
    }

    public function index(Request $request) {
        $user = $request->user();
        $relations = ['doctor.city', 'doctor.hospital'];

        if ($user->role != 3) {
            $relations[] = 'user:id,name,email,phone';
        }
        if ($user->role != 2) {
            $relations[] = 'doctor.user:id,name';
        }

        $appointments = $this->visibleAppointments($user)->with($relations)->get();
        if ((int) $user->role === 2) {
            $appointments->each->append('status_change_deadline');
        }

        return response()->json($appointments);
    }

    public function store(Request $request) {
        $user = $request->user();
        $validated = $request->validate([
            'doctor_id'        => ['required', 'integer', 'exists:doctors,id'],
            'appointment_date' => ['required', 'date', 'after:now'],
            'confirm_same_day' => ['sometimes', 'boolean'],
        ]);
        $date = Carbon::parse($validated['appointment_date'])->setTimezone(config('app.timezone'))->setMicrosecond(0);

        $appointment = DB::transaction(function () use ($validated, $user, $date) {
            // Coordina el alta con la revisión de citas al deshabilitar al paciente.
            $patient = User::lockForUpdate()->find($user->id);
            abort_unless($patient?->is_enabled, 401, 'Tu cuenta está deshabilitada');

            // Serializa las altas y los cambios de estado para el mismo doctor.
            $doctor = Doctor::lockForUpdate()->find($validated['doctor_id']);
            abort_unless($doctor, 404, 'Doctor no encontrado');
            if (!$doctor->user?->is_enabled) {
                abort(response()->json([
                    'code' => 'doctor_unavailable',
                    'message' => 'El doctor no está disponible para nuevas citas.',
                ], 409));
            }

            abort_if(
                $doctor->available_days !== null && !in_array($date->dayOfWeekIso, $doctor->available_days, true),
                400,
                'El doctor no atiende el día seleccionado'
            );

            $appointmentTime = $date->format('H:i:s');
            if ($doctor->start_time && $doctor->end_time) {
                abort_if(
                    $appointmentTime < date('H:i:s', strtotime($doctor->start_time)) ||
                    $appointmentTime > date('H:i:s', strtotime($doctor->end_time)),
                    400,
                    'La cita está fuera del horario de atención del doctor'
                );
            }

            $this->ensureAppointmentGap($patient->id, $doctor->id, $date);

            $dayStart = $date->copy()->startOfDay();
            if (empty($validated['confirm_same_day']) && $patient->appointments()
                ->where('status', '!=', 'cancelled')
                ->where('appointment_date', '>=', $dayStart)
                ->where('appointment_date', '<', $dayStart->copy()->addDay())
                ->exists()) {
                abort(response()->json([
                    'code' => 'same_day_confirmation_required',
                    'message' => 'Ya tienes una cita agendada ese día.',
                ], 409));
            }

            return Appointment::create([
                'user_id'          => $user->id,
                'doctor_id'        => $doctor->id,
                'appointment_date' => $date->toDateTimeString(),
            ]);
        });

        $appointment->load(['user:id,name,email,phone', 'doctor.user', 'doctor.city', 'doctor.hospital']);

        if ($appointment->doctor?->user) {
            try {
                $appointment->doctor->user->notify(new AppointmentCreatedNotification($appointment));
            }
            catch (TransportExceptionInterface) {
                Log::warning('No se pudo enviar la notificación de una cita registrada.');
            }
            $appointment->doctor->user->makeHidden(['email', 'phone', 'email_verified_at', 'role', 'created_at', 'updated_at']);
        }

        return response()->json($appointment, 201);
    }

    public function show(Request $request, string $id) {
        $appointment = $this->visibleAppointments($request->user())
            ->with(['user:id,name,email,phone', 'doctor.user:id,name', 'doctor.city', 'doctor.hospital'])
            ->find($id);

        abort_unless($appointment, 404, 'Cita no encontrada');

        if ((int) $request->user()->role === 2) {
            $appointment->append('status_change_deadline');
        }

        return response()->json($appointment);
    }

    public function updateStatus(Request $request, string $id) {
        $appointment = Appointment::find($id);
        abort_unless($appointment, 404, 'Cita no encontrada');
        $user = $request->user();
        abort_unless($appointment->doctor?->user_id === $user->id, 403, 'No autorizado');

        $validated = $request->validate([
            'status' => ['required', 'in:pending,confirmed,cancelled,completed'],
        ]);

        $appointment = DB::transaction(function () use ($appointment, $user, $validated) {
            User::lockForUpdate()->findOrFail($appointment->user_id);
            $doctor = Doctor::lockForUpdate()->find($appointment->doctor_id);
            abort_unless($doctor, 404, 'Cita no encontrada');
            abort_unless($doctor->user_id === $user->id, 403, 'No autorizado');

            $current = Appointment::find($appointment->id);
            abort_unless($current, 404, 'Cita no encontrada');

            $startsAt = $current->startsAt();
            $isCompletion = $current->status === 'confirmed' && $validated['status'] === 'completed';
            if ($startsAt->lte(now()) && !$isCompletion) {
                abort(response()->json([
                    'code' => 'appointment_status_locked',
                    'message' => 'Después de la hora de la cita, solo se puede marcar una cita confirmada como completada.',
                ], 409));
            }

            if ($current->status === 'cancelled' && $validated['status'] !== 'cancelled') {
                $this->ensureAppointmentGap($current->user_id, $current->doctor_id, $startsAt);
            }

            $current->update(['status' => $validated['status']]);

            return $current;
        });

        return response()->json($appointment);
    }

    private function ensureAppointmentGap(int $patientId, int $doctorId, Carbon $date): void {
        $nearby = Appointment::where('status', '!=', 'cancelled')
            ->where('appointment_date', '>', $date->copy()->subMinutes(self::MINIMUM_GAP_MINUTES))
            ->where('appointment_date', '<', $date->copy()->addMinutes(self::MINIMUM_GAP_MINUTES));

        abort_if((clone $nearby)->where('user_id', $patientId)->exists(), 400,
            'Debe haber al menos 30 minutos entre tus citas.');
        abort_if($nearby->where('doctor_id', $doctorId)->exists(), 400,
            'El doctor tiene otra cita a menos de 30 minutos del horario elegido.');
    }
}
