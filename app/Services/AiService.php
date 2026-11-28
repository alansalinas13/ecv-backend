<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiService {
    public function generateEvaluationSummary(array $answers): string {
        $factors = [];
        foreach ([
            'smoker' => 'tabaquismo',
            'hypertension' => 'hipertensión',
            'diabetes' => 'diabetes',
            'obesity' => 'obesidad',
        ] as $field => $label) {
            if ($answers[$field]) {
                $factors[] = $label;
            }
        }
        if (!$answers['exercise']) {
            $factors[] = 'falta de actividad física regular';
        }

        $systemPrompt = <<<'PROMPT'
        Redacta dos frases en español y en texto plano.
        En la primera frase, menciona la edad declarada y las opciones marcadas. Ejemplo: «La persona declaró tener 48 años y marcó tabaquismo en el cuestionario». Si la lista está vacía, indica que no marcó ninguna opción.
        En la segunda frase, escribe «Este resumen es educativo y no reemplaza la atención médica».
        Usa solo los datos recibidos. No expliques las enfermedades ni sus consecuencias. No calcules puntajes ni estimes niveles de riesgo, probabilidades o diagnósticos. Omite tratamientos y medicación.
        PROMPT;

        return $this->generate(
            json_encode([
                'edad_declarada' => (int) $answers['age'],
                'opciones_marcadas' => $factors,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            $systemPrompt
        );
    }

    public function generate(string $prompt, string $systemPrompt): string {
        try {
            $response = Http::timeout((int) config('ai.timeout', 120))
                ->post(rtrim(config('ai.base_url'), '/').'/api/generate', [
                    'model'  => config('ai.model'),
                    'system' => $systemPrompt,
                    'prompt' => $prompt,
                    'stream' => false,
                    'options' => config('ai.options'),
                ]);
        }
        catch (ConnectionException $exception) {
            throw new RuntimeException('No se pudo establecer conexión con el servicio de IA', 0, $exception);
        }

        $result = $response->json('response');

        if (!$response->successful() || !is_string($result) || trim($result) === '') {
            throw new RuntimeException('Respuesta inválida del servicio de IA');
        }

        return trim($result);
    }
}
