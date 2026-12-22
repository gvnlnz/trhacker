<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ExportRequest;
use App\Http\Responses\ExportResponse;
use App\Services\DiaryExporter;
use Illuminate\Database\Eloquent\Builder;

class WorkoutController extends Controller
{
    public function __construct(private DiaryExporter $exporter) {}

    public function index(ExportRequest $request): ExportResponse
    {
        $workouts = $request->user()->workouts()
            ->when($request->validated('from'), fn (Builder $query, string $from) => $query->whereDate('date', '>=', $from))
            ->when($request->validated('to'), fn (Builder $query, string $to) => $query->whereDate('date', '<=', $to))
            ->latest('date')
            ->latest('id')
            ->get();

        return new ExportResponse($this->exporter->workouts($workouts));
    }

    public function show(ExportRequest $request, int $workout): ExportResponse
    {
        return new ExportResponse($this->exporter->workout($request->user()->workouts()->findOrFail($workout)));
    }
}
