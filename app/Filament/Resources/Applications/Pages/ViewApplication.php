<?php

namespace App\Filament\Resources\Applications\Pages;

use App\Filament\Resources\Applications\ApplicationResource;
use App\Filament\Resources\Applications\Schemas\ApplicationInfolist;
use App\Models\AuditLog;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewApplication extends ViewRecord
{
    protected static string $resource = ApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->decisionAction('approve', 'approved', 'Approve', 'success', 'heroicon-o-check-circle'),
            $this->decisionAction('reject', 'rejected', 'Reject', 'danger', 'heroicon-o-x-circle'),
            $this->decisionAction('reupload', 'reupload_requested', 'Request re-upload', 'warning', 'heroicon-o-arrow-path'),
        ];
    }

    /** A human decision always needs a written reason and lands in the audit log. The agent cannot call this. */
    private function decisionAction(string $name, string $decision, string $label, string $color, string $icon): Action
    {
        return Action::make($name)
            ->label($label)
            ->color($color)
            ->icon($icon)
            ->disabled(fn () => in_array($this->record->status, ['queued', 'running'], true))
            ->requiresConfirmation()
            ->modalDescription(fn () => $decision === 'approved' && $this->record->verdict !== 'verified'
                ? 'The checks found problems with this document. Approving overrides them, so explain why.'
                : 'Your note is saved with your name in the audit log.')
            ->schema([
                Textarea::make('note')->label('Note')->required()->maxLength(1000)->rows(3),
            ])
            ->action(function (array $data) use ($decision, $label) {
                $previous = $this->record->decision;
                $this->record->update([
                    'decision' => $decision,
                    'decision_note' => $data['note'],
                    'decided_by' => auth()->id(),
                    'decided_at' => now(),
                ]);
                AuditLog::record("decision_{$decision}", $this->record, array_filter([
                    'note' => $data['note'],
                    'agent_verdict' => $this->record->verdict,
                    'replaces' => $previous,
                ]));

                Notification::make()->title("{$label}: saved")->success()->send();
                $this->redirect(static::getResource()::getUrl('view', ['record' => $this->record])); // fresh audit log and decision on screen
            });
    }
}
