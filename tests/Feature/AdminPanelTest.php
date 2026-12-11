<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin/applications')->assertRedirect('/admin/login');
    }

    public function test_reviewer_sees_the_case_list_and_a_case(): void
    {
        $reviewer = User::factory()->create(['role' => 'reviewer']);
        $case = Application::create(['request_text' => 'Verify Priya Sharma marksheet', 'applicant_name' => 'Priya Sharma']);

        $this->actingAs($reviewer)->get('/admin/applications')->assertOk()->assertSee('Priya Sharma');
        $this->actingAs($reviewer)->get("/admin/applications/{$case->uuid}")->assertOk()->assertSee('Verify Priya Sharma marksheet');
    }

    public function test_only_admins_may_delete_cases(): void
    {
        $case = Application::create(['request_text' => 'x']);

        $this->actingAs(User::factory()->create(['role' => 'reviewer']));
        $this->assertFalse(\App\Filament\Resources\Applications\ApplicationResource::canDelete($case));

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->assertTrue(\App\Filament\Resources\Applications\ApplicationResource::canDelete($case));
    }

    public function test_users_without_a_role_cannot_enter_the_panel(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'guest']))->get('/admin/applications')->assertForbidden();
    }
}
