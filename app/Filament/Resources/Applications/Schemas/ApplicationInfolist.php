<?php

namespace App\Filament\Resources\Applications\Schemas;

use App\Filament\Resources\Applications\Tables\ApplicationsTable;
use App\Support\Mask;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ApplicationInfolist
{
    /** Stored values shown in the audit log as people read them. */
    private const LABELS = ['needs_review' => 'Needs review', 'mismatch' => 'Mismatch', 'verified' => 'Verified'] + self::DECISIONS;

    public const DECISIONS = ['approved' => 'Approved', 'rejected' => 'Rejected', 'reupload_requested' => 'Re-upload requested'];

    public static function configure(Schema $schema): Schema
    {
        $result = fn (string $state) => match ($state) { 'pass' => 'success', 'fail' => 'danger', default => 'warning' };

        return $schema
            ->columns(1)
            ->components([
                Section::make('Request')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('request_text')->label('What the officer asked')->columnSpanFull(),
                        TextEntry::make('applicant_name')->label('Applicant')->placeholder('Not read yet'),
                        TextEntry::make('verdict')->label('Agent verdict (rule-based)')->badge()->placeholder('-')
                            ->formatStateUsing(fn (string $state) => ApplicationsTable::VERDICTS[$state] ?? $state)
                            ->color(fn (string $state) => match ($state) { 'verified' => 'success', 'mismatch' => 'danger', default => 'warning' }),
                        TextEntry::make('decision')->label('Human decision')->badge()->placeholder('Waiting for a reviewer')
                            ->formatStateUsing(fn (string $state) => self::DECISIONS[$state] ?? $state)
                            ->color(fn (string $state) => match ($state) { 'approved' => 'success', 'rejected' => 'danger', default => 'warning' }),
                        TextEntry::make('duration_ms')->label('Agent time')->placeholder('-')
                            ->formatStateUsing(fn ($state) => number_format($state / 1000, 1).' s'),
                        TextEntry::make('decision_note')->label('Reviewer note')->placeholder('-')->columnSpan(2)
                            ->visible(fn ($record) => $record->decision !== null),
                        TextEntry::make('decider.name')->label('Decided by')
                            ->formatStateUsing(fn ($state, $record) => $state.' · '.$record->decided_at?->diffForHumans())
                            ->visible(fn ($record) => $record->decision !== null),
                    ]),

                Grid::make(3)->schema([
                    Section::make('Document')
                        ->columnSpan(1)
                        ->schema([ViewEntry::make('documents')->hiddenLabel()->view('filament.document-preview')]),

                    Section::make('Checks')
                        ->description('Decided by fixed rules in code. The AI only read the document.'
                            .(Mask::shouldMask() ? ' Identity numbers are masked for reviewers.' : ''))
                        ->columnSpan(2)
                        ->schema([
                            RepeatableEntry::make('checks')->hiddenLabel()
                                ->table([
                                    TableColumn::make('Check'),
                                    TableColumn::make('On the document'),
                                    TableColumn::make('In the registry'),
                                    TableColumn::make('Result'),
                                ])
                                ->schema([
                                    TextEntry::make('field')->formatStateUsing(fn (string $state) => $state === 'gpa' ? 'GPA' : ucfirst(str_replace('_', ' ', $state))),
                                    TextEntry::make('document_value')->placeholder('-')
                                        ->formatStateUsing(fn ($state, $record) => Mask::field($record->field, $state))
                                        ->helperText(fn ($record) => $record->source_snippet && ! in_array($record->field, Mask::FIELDS, true)
                                            ? '“'.str($record->source_snippet)->limit(60).'”' : null),
                                    TextEntry::make('registry_value')->placeholder('-')
                                        ->formatStateUsing(fn ($state, $record) => Mask::field($record->field, $state)),
                                    TextEntry::make('result')->badge()->color($result)
                                        ->formatStateUsing(fn (string $state) => strtoupper($state))
                                        ->helperText(fn ($record) => $record->reason),
                                ]),
                        ]),
                ]),

                Section::make('What the agent did')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('steps')->hiddenLabel()
                            ->table([TableColumn::make('#'), TableColumn::make('Step'), TableColumn::make('Why'), TableColumn::make('Status')])
                            ->schema([
                                TextEntry::make('position'),
                                TextEntry::make('tool')->state(fn ($record) => ucfirst(str_replace('_', ' ', $record->tool ?? $record->type))),
                                TextEntry::make('reason')->placeholder('-')
                                    ->formatStateUsing(fn ($state) => Mask::text($state))
                                    ->helperText(fn ($record) => $record->type === 'question'
                                        ? Mask::text('Q: '.($record->input['question'] ?? '').' A: '.($record->output['answer'] ?? 'not answered yet')) : null),
                                TextEntry::make('status')->badge()
                                    ->color(fn (string $state) => match ($state) { 'ok' => 'success', 'failed' => 'danger', default => 'warning' }),
                            ]),
                    ]),

                Section::make('Outgoing email')
                    ->visible(fn ($record) => $record->emails()->exists())
                    ->schema([
                        RepeatableEntry::make('emails')->hiddenLabel()
                            ->table([TableColumn::make('To'), TableColumn::make('Subject'), TableColumn::make('Status')])
                            ->schema([
                                TextEntry::make('to'),
                                TextEntry::make('subject'),
                                TextEntry::make('status')->badge()
                                    ->color(fn (string $state) => match ($state) { 'sent' => 'success', 'discarded' => 'gray', default => 'warning' })
                                    ->helperText(fn ($record) => $record->approved_at ? 'Approved '.$record->approved_at->diffForHumans() : null),
                            ]),
                    ]),

                Section::make('Audit log')
                    ->description('Every action by the agent and by people, newest first.')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('auditLogs')->hiddenLabel()
                            ->table([TableColumn::make('When'), TableColumn::make('Who'), TableColumn::make('What'), TableColumn::make('Details')])
                            ->schema([
                                TextEntry::make('created_at')->since(),
                                TextEntry::make('actor')->state(fn ($record) => $record->user?->name ?? (['agent' => 'Agent'][$record->actor] ?? 'Officer')),
                                TextEntry::make('action')->formatStateUsing(fn (string $state) => ucfirst(str_replace('_', ' ', $state))),
                                TextEntry::make('details')->placeholder('-')
                                    ->state(fn ($record) => $record->details ? Mask::text(collect($record->details)->map(fn ($v, $k) => ucfirst(str_replace('_', ' ', $k)).': '.(is_scalar($v) ? (self::LABELS[$v] ?? $v) : json_encode($v)))->implode(' · ')) : null),
                            ]),
                    ]),
            ]);
    }
}
