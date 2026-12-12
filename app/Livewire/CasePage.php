<?php

namespace App\Livewire;

use App\Jobs\RunAgent;
use App\Models\Application;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;

/** The officer's view of one case: the plan, live progress, questions, the result and the email waiting for approval. */
class CasePage extends Component
{
    public Application $case;

    public string $answer = '';

    public function answerQuestion(?string $quick = null): void
    {
        $answer = trim($quick ?? $this->answer);
        if ($this->case->status !== 'awaiting_input' || $answer === '') {
            return;
        }

        $this->case->update(['status' => 'running']);
        RunAgent::dispatch($this->case, mb_substr($answer, 0, 500));
        $this->answer = '';
    }

    /** The only irreversible action. It happens on a human click and is written to the audit log. */
    public function approveEmail(int $id): void
    {
        $email = $this->case->emails()->where('status', 'draft')->findOrFail($id);

        Mail::raw($email->body, fn ($m) => $m->to($email->to)->subject($email->subject));
        $email->update(['status' => 'sent', 'approved_at' => now(), 'approved_by' => auth()->id()]);
        $this->case->update(['status' => 'completed']);
        AuditLog::record('email_sent', $this->case, ['to' => $email->to, 'subject' => $email->subject], auth()->check() ? 'user' : 'requester');
    }

    public function discardEmail(int $id): void
    {
        $this->case->emails()->where('status', 'draft')->findOrFail($id)->update(['status' => 'discarded']);
        $this->case->update(['status' => 'completed']);
        AuditLog::record('email_discarded', $this->case, [], auth()->check() ? 'user' : 'requester');
    }

    public function retry(): void
    {
        if ($this->case->status !== 'failed' && ! $this->stuck()) {
            return;
        }

        $this->case->steps()->delete();
        $this->case->checks()->delete();
        $this->case->update(['status' => 'queued', 'agent_state' => null, 'verdict' => null, 'verdict_reasons' => null, 'pending_question' => null]);
        AuditLog::record('agent_retried', $this->case, [], auth()->check() ? 'user' : 'requester');
        RunAgent::dispatch($this->case);
    }

    /** The worker died mid-run: nothing has moved for 5 minutes (a normal run takes under 2). */
    private function stuck(): bool
    {
        $last = $this->case->steps()->max('created_at') ?? $this->case->updated_at;

        // Only 'running': a queued case may still be waiting behind other jobs, and retrying it would run it twice.
        return $this->case->status === 'running' && \Illuminate\Support\Carbon::parse($last)->lt(now()->subMinutes(5));
    }

    public function render()
    {
        $this->case->refresh()->load('documents', 'steps', 'checks', 'emails');

        return view('livewire.case-page', [
            'plan' => $this->case->steps->firstWhere('type', 'plan'),
            'working' => in_array($this->case->status, ['queued', 'running'], true),
            'stuck' => $this->stuck(),
            'draft' => $this->case->emails->firstWhere('status', 'draft'),
            'sent' => $this->case->emails->firstWhere('status', 'sent'),
            'discarded' => $this->case->emails->firstWhere('status', 'discarded'),
        ]);
    }
}
