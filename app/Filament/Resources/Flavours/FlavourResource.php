<?php

namespace App\Filament\Resources\Flavours;

use App\Filament\Resources\Flavours\Pages\CreateFlavour;
use App\Filament\Resources\Flavours\Pages\EditFlavour;
use App\Filament\Resources\Flavours\Pages\ListFlavours;
use App\Filament\Resources\Flavours\Schemas\FlavourForm;
use App\Filament\Resources\Flavours\Tables\FlavoursTable;
use App\Models\Flavour;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class FlavourResource extends Resource
{
    protected static ?string $model = Flavour::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?string $recordTitleAttribute = 'name_fr';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('Catalogue');
    }

    public static function getModelLabel(): string
    {
        return __('flavour');
    }

    public static function getPluralModelLabel(): string
    {
        return __('flavours');
    }

    public static function form(Schema $schema): Schema
    {
        return FlavourForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FlavoursTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['media', 'categories']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFlavours::route('/'),
            'create' => CreateFlavour::route('/create'),
            'edit' => EditFlavour::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
