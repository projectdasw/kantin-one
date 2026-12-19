<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Storage;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    public static function getModelLabel(): string
    {
        return __('menu');
    }

    public static function getPluralModelLabel(): string
    {
        return __('menu');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')->label(__('Kode menu'))->required()->maxLength(30)->unique(ignoreRecord: true),
                Select::make('outlet_id')->label(__('Outlet'))->relationship('outlet', 'name')->searchable()->preload()->required(),
                TextInput::make('name')->label(__('Nama menu'))->required()->maxLength(255),
                TextInput::make('price')->label(__('Harga'))->numeric()->prefix('Rp')->minValue(0.01)->required(),
                Textarea::make('description')->label(__('Deskripsi'))->rows(3)->columnSpanFull(),
                FileUpload::make('image')->label(__('Foto menu'))->image()->disk('public')->directory('products')->visibility('public')->maxSize(2048),
                Toggle::make('is_active')->label(__('Tersedia'))->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label(__('Kode'))->searchable()->sortable(),
                TextColumn::make('name')->label(__('Nama menu'))->searchable()->sortable(),
                TextColumn::make('outlet.name')->label(__('Outlet'))->searchable()->sortable(),
                TextColumn::make('price')->label(__('Harga'))->money('IDR')->sortable(),
                IconColumn::make('is_active')->label(__('Tersedia'))->boolean(),
                TextColumn::make('created_at')->label(__('Dibuat'))->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('is_active')->label(__('Status'))->options([1 => __('Aktif'), 0 => __('Nonaktif')]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                ForceDeleteAction::make()
                    ->visible(fn (Product $record): bool => ! $record->orderItems()->exists())
                    ->action(function (Product $record): void {
                        $image = $record->image;
                        $record->forceDelete();

                        if ($image) {
                            Storage::disk('public')->delete($image);
                        }
                    }),
                RestoreAction::make()->action(function (Product $record): void {
                    $record->is_active = false;
                    $record->restore();
                }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateProduct::route('/create'),
            'index' => ManageProducts::route('/'),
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
