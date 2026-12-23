<?php

namespace App\Filament\Clusters\Settings\Resources\ImapConnections;

use App\Filament\Clusters\Settings\Resources\ImapConnections\Pages\CreateImapConnection;
use App\Filament\Clusters\Settings\Resources\ImapConnections\Pages\EditImapConnection;
use App\Filament\Clusters\Settings\Resources\ImapConnections\Pages\ListImapConnections;
use App\Filament\Clusters\Settings\Resources\ImapConnections\RelationManagers\ErrorLogsRelationManager;
use App\Filament\Clusters\Settings\Resources\ImapConnections\Schemas\ImapConnectionForm;
use App\Filament\Clusters\Settings\Resources\ImapConnections\Tables\ImapConnectionsTable;
use App\Filament\Clusters\Settings\SettingsCluster;
use App\Models\ImapConnection;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ImapConnectionResource extends Resource
{
    protected static ?string $model = ImapConnection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static ?string $cluster = SettingsCluster::class;

    protected static ?string $modelLabel = 'IMAP connection';

    protected static ?string $pluralModelLabel = 'IMAP connections';

    protected static ?string $recordTitleAttribute = 'username';

    public static function form(Schema $schema): Schema
    {
        return ImapConnectionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ImapConnectionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ErrorLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListImapConnections::route('/'),
            'create' => CreateImapConnection::route('/create'),
            'edit' => EditImapConnection::route('/{record}/edit'),
        ];
    }
}
