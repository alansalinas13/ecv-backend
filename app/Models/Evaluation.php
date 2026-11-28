<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    public const SUMMARY_UNAVAILABLE = 'No se pudo generar el resumen inteligente en este momento.';

    protected $fillable = [
        'user_id',
        'answers',
        'risk_level',
        'ai_summary',
    ];

    protected $casts = [
        'answers' => 'array',
    ];

    protected $appends = ['score'];

    protected function aiSummary(): Attribute
    {
        $plainText = static function (?string $summary): ?string {
            if ($summary === null) {
                return null;
            }

            // Conserva la prosa que antecede a una copia de los datos o a un bloque de código.
            $text = substr($summary, 0, strcspn($summary, '{[`'));
            $text = str_replace(['**', '__'], '', $text);
            $text = preg_replace('/^\h*(?:#+\h*)?Frase en (?:español|texto plano)\h*:\h*/imu', '', $text);

            return trim($text) !== '' ? trim($text) : self::SUMMARY_UNAVAILABLE;
        };

        return Attribute::make(get: $plainText, set: $plainText);
    }

    public function getScoreAttribute(): ?int
    {
        $answers = $this->answers;

        if (!is_array($answers) || !isset($answers['age'], $answers['smoker'], $answers['hypertension'], $answers['diabetes'], $answers['obesity'], $answers['exercise'])) {
            return null;
        }

        return self::calculateScore($answers);
    }

    public static function calculateScore(array $answers): int
    {
        $score = 0;

        if ($answers['age'] >= 60) {
            $score += 2;
        }
        elseif ($answers['age'] >= 45) {
            $score += 1;
        }

        if ($answers['smoker']) {
            $score += 2;
        }

        if ($answers['hypertension']) {
            $score += 2;
        }

        if ($answers['diabetes']) {
            $score += 2;
        }

        if ($answers['obesity']) {
            $score += 1;
        }

        if (!$answers['exercise']) {
            $score += 1;
        }

        return $score;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
