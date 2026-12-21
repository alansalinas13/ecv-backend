<?php

namespace App\Services;

use Illuminate\Support\Arr;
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

        $age = (int) $answers['age'];
        $marked = Arr::join($factors, ', ', ' y ');
        $notice = 'Este resumen es educativo y no reemplaza la atención médica.';
        $choice = $factors ? "marcó {$marked}" : 'no marcó ninguna opción';
        $summary = [
            'persona' => "La persona declaró tener {$age} años y {$choice} en el cuestionario.\n\n{$notice}",
            'cuestionario' => "Según el cuestionario, la persona declaró {$age} años y {$choice}.\n\n{$notice}",
        ];
        $selected = json_decode($this->generate(
            "Edad declarada: {$age} años. Opciones marcadas: ".($marked ?: 'ninguna').'.',
            'Selecciona una redacción educativa en español para presentar los datos declarados. No calcules puntajes. Devuelve solo un objeto JSON con estilo: persona o cuestionario.',
            [
                'type' => 'object',
                'properties' => ['estilo' => ['type' => 'string', 'enum' => array_keys($summary)]],
                'required' => ['estilo'],
                'additionalProperties' => false,
            ],
        ), true);
        $style = is_array($selected) && array_keys($selected) === ['estilo'] && is_string($selected['estilo'])
            ? $selected['estilo'] : 'persona';

        return $summary[$style] ?? $summary['persona'];
    }

    public function generate(string $prompt, string $systemPrompt, ?array $format = null, array $options = []): string {
        $payload = [
            'model' => config('ai.model'),
            'system' => $systemPrompt,
            'prompt' => $prompt,
            'stream' => false,
            'options' => array_replace(config('ai.options'), $options),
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
