<?php

namespace App\Filament\Resources\Applications\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ApplicationsTable
{
    public const STATUSES = [
        'queued' => 'Queued',
        'running' => 'Agent working',
        'awaiting_confirmation' => 'Awaiting confirmation',
        'needs_review' => 'Needs review',
        'completed' => 'Completed',
        'failed' => 'Failed',
    ];

    public const VERDICTS = [
        'verified' => 'Verified',
        'needs_review' => 'Needs review',
        'mismatch' => 'Mismatch',
    ];

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Received')->since()->sortable(),
                TextColumn::make('applicant_name')->label('Applicant')->placeholder('Not read yet')->searchable(),
                TextColumn::make('request_text')->label('Request')->limit(60)->searchable(),
                TextColumn::make('country')->badge()->placeholder('-'),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => self::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'completed' => 'success',
                        'failed' => 'danger',
                        'needs_review', 'awaiting_confirmation' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('verdict')->badge()->placeholder('-')
                    ->formatStateUsing(fn (string $state) => self::VERDICTS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'verified' => 'success',
                        'mismatch' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('documents_count')->counts('documents')->label('Docs'),
            ])
            ->filters([
                SelectFilter::make('status')->options(self::STATUSES),
                SelectFilter::make('verdict')->options(self::VERDICTS),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
