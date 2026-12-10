<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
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

    protected static ?string $modelLabel = 'menu';

    protected static ?string $pluralModelLabel = 'menu';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')->label('Kode menu')->required()->maxLength(30)->unique(ignoreRecord: true),
                Select::make('tenant_id')->label('Tenant')->relationship('tenant', 'name')->searchable()->preload()->required(),
                TextInput::make('name')->label('Nama menu')->required()->maxLength(255),
                TextInput::make('price')->label('Harga')->numeric()->prefix('Rp')->minValue(0.01)->required(),
                Textarea::make('description')->label('Deskripsi')->rows(3)->columnSpanFull(),
                FileUpload::make('image')->label('Foto menu')->image()->disk('public')->directory('products')->visibility('public')->maxSize(2048),
                Toggle::make('is_active')->label('Tersedia')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama menu')->searchable()->sortable(),
                TextColumn::make('tenant.name')->label('Tenant')->searchable()->sortable(),
                TextColumn::make('price')->label('Harga')->money('IDR')->sortable(),
                IconColumn::make('is_active')->label('Tersedia')->boolean(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('is_active')->label('Status')->options([1 => 'Aktif', 0 => 'Nonaktif']),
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
