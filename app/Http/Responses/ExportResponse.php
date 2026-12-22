<?php

namespace App\Http\Responses;

use App\Enums\ExportFormat;
use App\Services\DiaryExporter;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Response;

/**
 * Renders an export payload in the format asked by the `format` query parameter.
 */
class ExportResponse implements Responsable
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(private array $payload) {}

    public function toResponse($request): Response
    {
        $format = $request->enum('format', ExportFormat::class) ?? ExportFormat::Json;

        return response(app(DiaryExporter::class)->render($this->payload, $format), headers: [
            'Content-Type' => match ($format) {
                ExportFormat::Json => 'application/json',
                ExportFormat::Markdown => 'text/markdown; charset=UTF-8',
            },
        ]);
    }
}
