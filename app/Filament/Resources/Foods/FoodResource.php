<?php

namespace App\Filament\Resources\Foods;

use App\Enums\FoodCategory;
use App\Models\Food;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class FoodResource extends Resource
{
    protected static ?string $model = Food::class;

    protected static ?string $slug = 'cibi';

    protected static ?string $modelLabel = 'cibo';

    protected static ?string $pluralModelLabel = 'cibi';

    protected static ?string $navigationLabel = 'Cibi';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereBelongsTo(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components(self::formFields());
    }

    /**
     * Shared with the "create food" form of the meals page.
     *
     * @return list<Field>
     */
    public static function formFields(): array
    {
        return [
            TextInput::make('name')
                ->label('Nome')
                ->trim()
                ->required()
                ->maxLength(100)
                ->unique(Food::class, 'name', modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('user_id', auth()->id())),
            CheckboxList::make('categories')
                ->label('Caratteristiche')
                ->options(FoodCategory::class)
                ->columns(2)
                ->required(),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('meals'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nome')->searchable()->sortable(),
                TextColumn::make('categories')->label('Caratteristiche')->badge(),
                TextColumn::make('meals_count')->label('Usato in')->suffix(' pasti')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (Food $record): bool => $record->meals()->doesntExist()),
            ])
            ->emptyStateHeading('Nessun cibo')
            ->emptyStateDescription('I cibi che inserisci nei pasti compaiono qui.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageFoods::route('/'),
        ];
    }
}
