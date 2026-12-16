<?php

namespace App\Filament\Resources\LegalDocuments\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RelatedDocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'relatedDocuments';

    // Kebalikan dari relasi self-referencing di atas — tanpa ini Filament
    // menebak nama konvensional "legalDocuments" yang tidak ada di model,
    // sehingga AttachAction gagal (Call to undefined method ... legalDocuments())
    protected static ?string $inverseRelationship = 'referencedByDocuments';

    protected static ?string $title = 'Dokumen Terkait (Mencabut/Mengubah)';

    private static function relationTypeOptions(): array
    {
        return [
            'Mencabut' => 'Mencabut',
            'Mengubah' => 'Mengubah',
            'Mencabut Sebagian' => 'Mencabut Sebagian',
            'Mengubah Sebagian' => 'Mengubah Sebagian',
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->disabled()
                    ->columnSpanFull(),
                Select::make('relation_type')
                    ->label('Tipe Hubungan')
                    ->options(self::relationTypeOptions())
                    ->required()
                    ->native(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('relation_type')
                    ->label('Tipe Hubungan')
                    ->badge()
                    ->color(fn (?string $state): string => match (true) {
                        str_contains(strtolower((string) $state), 'cabut') => 'danger',
                        str_contains(strtolower((string) $state), 'ubah')  => 'warning',
                        default                                            => 'info',
                    })
                    ->sortable(),
                TextColumn::make('document_number')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('year')
                    ->label('Tahun')
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Judul')
                    ->wrap()
                    ->searchable()
                    ->limit(50),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                AttachAction::make()
                    ->recordSelectOptionsQuery(fn (Builder $query) => $query->where('legal_documents.id', '!=', $this->getOwnerRecord()->getKey()))
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Select::make('relation_type')
                            ->label('Tipe Hubungan')
                            ->options(self::relationTypeOptions())
                            ->required()
                            ->default('Mencabut')
                            ->native(false),
                    ])
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                EditAction::make(),
                DetachAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
                ]),
            ]);
    }
}
