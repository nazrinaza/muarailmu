<?php

namespace App\Filament\Resources\ShippingRates;

use App\Enums\Region;
use App\Filament\Support\Ringgit;
use App\Models\ShippingRate;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class ShippingRateResource extends Resource
{
    protected static ?string $model = ShippingRate::class;

    protected static ?string $modelLabel = 'kadar pos';

    protected static ?string $pluralModelLabel = 'Kadar pos';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('region')->label('Wilayah')->options(Region::class)->required(),
            TextInput::make('max_weight_g')->label('Sehingga berat')->suffix('gram')->integer()->minValue(1)->required()
                ->unique(modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('region', $get('region')))
                ->validationMessages(['unique' => 'Kadar untuk wilayah dan berat ini sudah ada.']),
            Ringgit::input('price_sen')->label('Kos pos')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(fn ($query) => $query->orderBy('region')->orderBy('max_weight_g'))
            ->emptyStateDescription('Checkout melalui pos ditutup sehingga ada kadar untuk setiap wilayah.')
            ->columns([
                TextColumn::make('region')->label('Wilayah'),
                TextColumn::make('max_weight_g')->label('Sehingga berat')->suffix(' gram'),
                TextColumn::make('price_sen')->label('Kos pos')->formatStateUsing(fn (int $state) => Ringgit::format($state)),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShippingRates::route('/'),
            'create' => Pages\CreateShippingRate::route('/create'),
            'edit' => Pages\EditShippingRate::route('/{record}/edit'),
        ];
    }
}
