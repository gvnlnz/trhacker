<?php

namespace App\Filament\Actions;

use App\Enums\ExportFormat;
use App\Services\DiaryExporter;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Js;

/**
 * "Copy" menu. The text is rendered with the page and copied by the browser, which
 * adds the body data it keeps locally: the server never receives them.
 */
class CopyExportAction
{
    /**
     * @param  Closure  $payload  Returns the DiaryExporter payload; supports Filament's utility injection.
     */
    public static function make(string $label, Closure $payload): ActionGroup
    {
        return ActionGroup::make([
            self::format('copyMarkdown', 'Markdown', ExportFormat::Markdown, $payload),
            self::format('copyJson', 'JSON', ExportFormat::Json, $payload),
        ])
            ->label($label)
            ->icon(Heroicon::OutlinedClipboardDocument)
            ->color('gray');
    }

    private static function format(string $name, string $label, ExportFormat $format, Closure $payload): Action
    {
        return Action::make($name)
            ->label("Copia come {$label}")
            ->icon(Heroicon::OutlinedClipboardDocument)
            ->alpineClickHandler(function (Action $action) use ($format, $payload): string {
                $text = app(DiaryExporter::class)->render($action->evaluate($payload), $format);

                return 'window.trhacker.copyExport('.Js::from($text).', '.Js::from($format->value).')';
            });
    }
}
