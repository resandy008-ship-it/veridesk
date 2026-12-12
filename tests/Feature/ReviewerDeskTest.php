<?php

namespace Tests\Feature;

use App\Filament\Resources\Applications\Pages\ViewApplication;
use App\Models\Application;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewerDeskTest extends TestCase
{
    use RefreshDatabase;

    private function caseWithChecks(): Application
    {
        $case = Application::create(['request_text' => 'Verify Priya', 'applicant_name' => 'Priya Sharma', 'status' => 'completed', 'verdict' => 'mismatch']);
        $case->checks()->create(['field' => 'document_number', 'document_value' => 'KU23-104582', 'registry_value' => 'KU23-104582', 'result' => 'pass', 'reason' => 'Found in the registry.']);
        $case->steps()->create(['position' => 1, 'type' => 'tool', 'tool' => 'lookup_registry', 'reason' => 'Look up KU23-104582 in the registry.', 'status' => 'ok']);
        $case->checks()->create(['field' => 'total_marks', 'document_value' => '1988', 'registry_value' => '1488', 'result' => 'fail', 'reason' => 'Total marks differ.']);

        return $case;
    }

    public function test_reviewers_see_identity_numbers_masked_and_admins_see_them_in_full(): void
    {
        $case = $this->caseWithChecks();

        $this->actingAs(User::factory()->create(['role' => 'reviewer']))
            ->get("/admin/applications/{$case->uuid}")->assertOk()
            ->assertSee('KU•••••••82')->assertDontSee('KU23-104582')->assertSee('Total marks differ.');

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get("/admin/applications/{$case->uuid}")->assertOk()->assertSee('KU23-104582');
    }

    public function test_a_decision_needs_a_note_and_is_written_to_the_audit_log(): void
    {
        $case = $this->caseWithChecks();
        $reviewer = User::factory()->create(['role' => 'reviewer', 'name' => 'Rina Reviewer']);
        $this->actingAs($reviewer);
        Filament::setCurrentPanel('admin');

        Livewire::test(ViewApplication::class, ['record' => $case->uuid])
            ->callAction('reject', data: ['note' => ''])
            ->assertHasActionErrors(['note' => 'required']);
        $this->assertNull($case->fresh()->decision);

        Livewire::test(ViewApplication::class, ['record' => $case->uuid])
            ->callAction('reject', data: ['note' => 'Marks were edited, registry shows 1488.'])
            ->assertHasNoActionErrors();

        $case->refresh();
        $this->assertSame('rejected', $case->decision);
        $this->assertTrue($case->decider->is($reviewer));
        $this->assertDatabaseHas('audit_logs', ['application_id' => $case->id, 'user_id' => $reviewer->id, 'action' => 'decision_rejected']);
    }
}
