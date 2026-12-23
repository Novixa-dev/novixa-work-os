<?php

namespace App\Modules\Work\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Modules\Work\Services\EffortReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class EffortController extends Controller
{
    public function __construct(private readonly EffortReport $report) {}

    /** One project's team. The whole team sees it, guests do not. */
    public function project(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);
        abort_if($request->user()->isGuest(), 403);

        return $this->respond($request, $project);
    }

    /** Everyone across all projects. */
    public function team(Request $request): JsonResponse
    {
        abort_unless($request->user()->isManager(), 403);

        return $this->respond($request, null);
    }

    private function respond(Request $request, ?Project $project): JsonResponse
    {
        $validated = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);

        return response()->json(['data' => $this->report->rows(
            $project,
            isset($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : null,
            isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : null,
        )]);
    }
}
