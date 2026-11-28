<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Evaluation;
use App\Services\AiService;

class EvaluationController extends Controller {
    public function index(Request $request) {
        $evaluations = Evaluation::where('user_id', $request->user()->id)
                                 ->latest()
                                 ->get();

        return response()->json($evaluations);
    }

    public function store(Request $request, AiService $aiService) {
        $validated = $request->validate([
            'answers'              => ['required', 'array:age,smoker,hypertension,diabetes,obesity,exercise'],
            'answers.age'          => ['required', 'integer', 'min:1'],
            'answers.smoker'       => ['required', 'boolean'],
            'answers.hypertension' => ['required', 'boolean'],
            'answers.diabetes'     => ['required', 'boolean'],
            'answers.obesity'      => ['required', 'boolean'],
            'answers.exercise'     => ['required', 'boolean'],
        ]);

        $answers = $validated['answers'];

        $score = Evaluation::calculateScore($answers);

        $riskLevel = match (true) {
            $score >= 7 => 'high',
            $score >= 4 => 'medium',
            default => 'low',
        };

        try {
            $aiSummary = $aiService->generateEvaluationSummary($answers);
        }
        catch (\RuntimeException $e) {
            $aiSummary = 'No se pudo generar el resumen inteligente en este momento.';
        }
        $evaluation = Evaluation::create([
            'user_id'    => $request->user()->id,
            'answers'    => $answers,
            'risk_level' => $riskLevel,
            'ai_summary' => $aiSummary,
        ]);

        return response()->json([
            'message'    => 'Evaluación registrada correctamente',
            'evaluation' => $evaluation,
            'score'      => $score,
            'ai_summary' => $aiSummary,
        ], 201);
    }
}
