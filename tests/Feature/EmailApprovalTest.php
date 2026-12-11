<?php

namespace Tests\Feature;

use App\Livewire\CasePage;
use App\Models\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class EmailApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_email_is_sent_only_when_the_user_approves_it(): void
    {
        Mail::fake();
        $case = Application::create(['request_text' => 'Verify and send to hr@acme.example', 'status' => 'awaiting_confirmation', 'verdict' => 'verified']);
        $draft = $case->emails()->create(['to' => 'hr@acme.example', 'subject' => 'Result', 'body' => 'Verified.']);

        $page = Livewire::test(CasePage::class, ['case' => $case])->assertSee('Approve and send');
        $this->assertSame('draft', $draft->fresh()->status, 'showing the page sends nothing');

        $page->call('approveEmail', $draft->id);

        $this->assertSame('sent', $draft->fresh()->status);
        $this->assertSame('completed', $case->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['application_id' => $case->id, 'action' => 'email_sent']);
    }

    public function test_a_discarded_draft_is_never_sent(): void
    {
        $case = Application::create(['request_text' => 'x', 'status' => 'awaiting_confirmation']);
        $draft = $case->emails()->create(['to' => 'hr@acme.example', 'subject' => 'Result', 'body' => 'x']);

        Livewire::test(CasePage::class, ['case' => $case])->call('discardEmail', $draft->id);

        $this->assertSame('discarded', $draft->fresh()->status);
        Livewire::test(CasePage::class, ['case' => $case->fresh()])->assertDontSee('Approve and send');
    }
}
