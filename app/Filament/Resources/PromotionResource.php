<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PromotionResource\Pages;
use App\Models\Promotion;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

class PromotionResource extends Resource
{
    protected static ?string $model = Promotion::class;

    protected static ?string $slug = 'promotions';

    /** El servidor guarda en UTC; en el panel las fechas se capturan y muestran en hora de México. */
    private const TIMEZONE = 'America/Mexico_City';

    public static function getNavigationGroup(): ?string
    {
        return 'Configuración';
    }

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-tag';
    }

    public static function getModelLabel(): string
    {
        return 'Promoción';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Promociones';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nombre')
                    ->placeholder('Promo Navidad')
                    ->helperText('Aparece junto al precio en el catálogo.')
                    ->required()
                    ->maxLength(60),
                Forms\Components\TextInput::make('price')
                    ->label('Precio de promoción')
                    ->prefix('$')
                    ->numeric()
                    ->minValue(1)
                    ->required()
                    ->helperText('Solo baja el precio: las figuras que ya cuestan menos no cambian.'),
                Forms\Components\Toggle::make('only_in_stock')
                    ->label('Solo figuras en existencia')
                    ->helperText('Las figuras "sobre pedido" conservan su precio normal.')
                    ->default(true)
                    ->columnSpan('full'),
                Forms\Components\DateTimePicker::make('starts_at')
                    ->label('Empieza')
                    ->helperText('Opcional. Vacío: en cuanto la actives.')
                    ->timezone(self::TIMEZONE)
                    ->seconds(false),
                Forms\Components\DateTimePicker::make('ends_at')
                    ->label('Termina')
                    ->helperText('Opcional. Vacío: hasta que la desactives.')
                    ->timezone(self::TIMEZONE)
                    ->seconds(false)
                    ->after('starts_at'),
                Forms\Components\Toggle::make('is_active')
                    ->label('Activa')
                    ->helperText('Apágala y todos los precios regresan a la normalidad.')
                    ->default(false)
                    ->columnSpan('full'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre'),
                Tables\Columns\TextColumn::make('price')
                    ->label('Precio')
                    ->money('MXN'),
                Tables\Columns\TextColumn::make('only_in_stock')
                    ->label('Aplica a')
                    ->formatStateUsing(fn (bool $state) => $state ? 'En existencia' : 'Todas'),
                Tables\Columns\TextColumn::make('period')
                    ->label('Vigencia')
                    ->state(fn (Promotion $record) => match (true) {
                        ! $record->starts_at && ! $record->ends_at => 'Sin fechas',
                        default => ($record->starts_at?->timezone(self::TIMEZONE)->format('d/m/Y H:i') ?? 'Desde ya')
                            .' → '.($record->ends_at?->timezone(self::TIMEZONE)->format('d/m/Y H:i') ?? 'Sin fin'),
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->state(fn (Promotion $record) => match (true) {
                        $record->isRunningAt(Carbon::now()) => 'En el catálogo',
                        $record->is_active && $record->starts_at?->isFuture() => 'Programada',
                        $record->is_active => 'Terminada',
                        default => 'Apagada',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'En el catálogo' => 'success',
                        'Programada' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Activa'),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->emptyStateHeading('Sin promociones')
            ->emptyStateDescription('Crea una para mostrar un precio especial en todo el catálogo, con el precio normal tachado.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePromotions::route('/'),
        ];
    }
}
