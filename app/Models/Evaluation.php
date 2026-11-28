<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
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
