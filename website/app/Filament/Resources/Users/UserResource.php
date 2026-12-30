<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Password;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $modelLabel = 'staf';

    protected static ?string $pluralModelLabel = 'Staf';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(255),
            TextInput::make('email')->label('Emel')->email()->required()->unique(),
            Select::make('role')->label('Peranan')->options(Role::class)->required()
                ->disabled(fn (?User $record) => $record?->is(auth()->user()) ?? false)
                ->helperText('Anda tidak boleh menukar peranan sendiri.'),
            TextInput::make('password')->label('Kata laluan')->password()->revealable()
                ->rule(Password::min(12))
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn (?string $state) => filled($state))
                ->helperText('Minimum 12 aksara. Kosongkan untuk mengekalkan yang sedia ada.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('email')->label('Emel')->searchable(),
                TextColumn::make('role')->label('Peranan')->badge(),
                IconColumn::make('mfa')->label('2FA')->boolean()->state(fn (User $record) => filled($record->getAppAuthenticationSecret())),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
