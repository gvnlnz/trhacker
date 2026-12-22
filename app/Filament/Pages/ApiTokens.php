<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class ApiTokens extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'API';

    protected static ?string $title = 'Accesso API';

    protected static ?string $slug = 'api-token';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.api-tokens';

    public ?string $plainTextToken = null;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => auth()->user()->tokens()->getQuery())
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nome'),
                TextColumn::make('created_at')->label('Creato')->dateTime('d/m/Y H:i'),
                TextColumn::make('last_used_at')->label('Ultimo uso')->dateTime('d/m/Y H:i')->placeholder('Mai'),
            ])
            ->recordActions([
                DeleteAction::make()->label('Revoca')->modalHeading('Revoca token')->successNotificationTitle('Token revocato'),
            ])
            ->emptyStateHeading('Nessun token')
            ->emptyStateDescription('Crea un token per leggere i tuoi dati via API.');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createToken')
                ->label('Nuovo token')
                ->icon(Heroicon::Plus)
                ->schema([
                    TextInput::make('name')->label('Nome')->placeholder('Es. script di backup')->trim()->required()->maxLength(255),
                ])
                ->action(function (array $data): void {
                    $this->plainTextToken = auth()->user()->createToken($data['name'], ['read'])->plainTextToken;
                }),
        ];
    }
}
