<?php

namespace App\Modules\Projects\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Modules\Projects\Requests\ProjectImportRequest;
use App\Modules\Projects\Services\ProjectPlanImporter;
use Illuminate\Http\JsonResponse;

class ProjectImportController extends Controller
{
    public function store(ProjectImportRequest $request, ProjectPlanImporter $importer): JsonResponse
    {
        ['project' => $project, 'created' => $created] = $importer->import($request->validated(), $request->user());

        AuditLog::log('project.imported', $project, ['code' => $project->code, 'created' => $created]);

        return response()->json([
            'message' => 'تم استيراد خطة المشروع / Project plan imported',
            'project' => ['id' => $project->id, 'code' => $project->code],
            'created' => $created,
        ], 201);
    }
}
