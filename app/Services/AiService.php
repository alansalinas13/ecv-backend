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
        Devuelve únicamente dos oraciones en español, sin etiquetas, encabezados, Markdown ni JSON.
        En la primera frase, menciona la edad declarada y las opciones marcadas. Ejemplo: «La persona declaró tener 48 años y marcó tabaquismo en el cuestionario». Si la lista está vacía, indica que no marcó ninguna opción.
        En la segunda frase, escribe «Este resumen es educativo y no reemplaza la atención médica».
        Usa solo los datos recibidos. No expliques las enfermedades ni sus consecuencias. No calcules puntajes ni estimes niveles de riesgo, probabilidades o diagnósticos. Omite tratamientos y medicación.
        PROMPT;

        $age = (int) $answers['age'];
        $marked = $factors ? implode(', ', $factors) : 'ninguna';

        return $this->generate("Edad declarada: {$age} años. Opciones marcadas: {$marked}.", $systemPrompt);
    }

    public function generate(string $prompt, string $systemPrompt, ?array $format = null): string {
        $payload = [
            'model' => config('ai.model'),
            'system' => $systemPrompt,
            'prompt' => $prompt,
            'stream' => false,
            'options' => config('ai.options'),
        ];
        if ($format !== null) {
            $payload['format'] = $format;
        }
        try {
            $response = Http::timeout((int) config('ai.timeout', 120))
                ->post(rtrim(config('ai.base_url'), '/').'/api/generate', $payload);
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
