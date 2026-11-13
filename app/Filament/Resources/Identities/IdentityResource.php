<?php

namespace App\Filament\Resources\Identities;

use App\Filament\Resources\Identities\Pages\CreateIdentity;
use App\Filament\Resources\Identities\Pages\EditIdentity;
use App\Filament\Resources\Identities\Pages\ListIdentities;
use App\Filament\Resources\Identities\RelationManagers\UsersRelationManager;
use App\Filament\Resources\Identities\Schemas\IdentityForm;
use App\Filament\Resources\Identities\Tables\IdentitiesTable;
use App\Models\Identity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class IdentityResource extends Resource
{
    protected static ?string $model = Identity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return IdentityForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return IdentitiesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            UsersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIdentities::route('/'),
            'create' => CreateIdentity::route('/create'),
            'edit' => EditIdentity::route('/{record}/edit'),
        ];
    }
}
