<?php

namespace App\Filament\Resources\Applications\Schemas;

use App\Filament\Resources\Applications\Tables\ApplicationsTable;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ApplicationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Request')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('request_text')->label('What the requester asked')->columnSpanFull(),
                        TextEntry::make('applicant_name')->label('Applicant')->placeholder('Not read yet'),
                        TextEntry::make('country')->placeholder('-'),
                        TextEntry::make('requester_email')->label('Result goes to')->placeholder('-'),
                        TextEntry::make('status')->badge()
                            ->formatStateUsing(fn (string $state) => ApplicationsTable::STATUSES[$state] ?? $state),
                        TextEntry::make('verdict')->badge()->placeholder('-')
                            ->formatStateUsing(fn (string $state) => ApplicationsTable::VERDICTS[$state] ?? $state),
                        TextEntry::make('created_at')->label('Received')->dateTime(),
                    ]),
                Section::make('Documents')
                    ->schema([
                        RepeatableEntry::make('documents')->hiddenLabel()->columns(3)->schema([
                            TextEntry::make('original_name')->label('File'),
                            TextEntry::make('kind')->placeholder('Not read yet'),
                            TextEntry::make('mime')->label('Type'),
                        ]),
                    ]),
            ]);
    }
}
