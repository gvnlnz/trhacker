<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ExportRequest;
use App\Http\Responses\ExportResponse;
use App\Services\DiaryExporter;

class DayController extends Controller
{
    public function __construct(private DiaryExporter $exporter) {}

    public function show(ExportRequest $request, string $date): ExportResponse
    {
        return new ExportResponse($this->exporter->day($request->user(), $date));
    }

    public function workouts(ExportRequest $request, string $date): ExportResponse
    {
        return new ExportResponse($this->exporter->day($request->user(), $date, withMeals: false));
    }

    public function meals(ExportRequest $request, string $date): ExportResponse
    {
        return new ExportResponse($this->exporter->day($request->user(), $date, withWorkouts: false));
    }
}
