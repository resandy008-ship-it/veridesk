<?php

namespace Tests\Feature;

use App\Jobs\RunAgent;
use App\Models\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CaseRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_the_request_box(): void
    {
        $this->get('/')->assertOk()->assertSee('What do you need?');
    }

    public function test_a_plain_language_request_with_a_document_creates_a_case(): void
    {
        Storage::fake('local');
        Queue::fake();

        $response = $this->post('/cases', [
            'request_text' => "Verify Priya Sharma's marksheet and send the result to hr@acme.example",
            'documents' => [UploadedFile::fake()->image('marksheet.jpg')],
        ]);

        $case = Application::firstOrFail();
        $response->assertRedirect(route('cases.show', $case));
        $this->assertSame('queued', $case->fresh()->status);
        $this->assertCount(1, $case->documents);
        Storage::disk('local')->assertExists($case->documents->first()->path);
        $this->assertDatabaseHas('audit_logs', ['application_id' => $case->id, 'action' => 'case_created']);
        Queue::assertPushed(RunAgent::class, fn ($job) => $job->case->is($case));
        $this->get(route('cases.show', $case))->assertOk()->assertSee('marksheet.jpg');
    }

    public function test_a_sample_case_starts_the_agent(): void
    {
        Storage::fake('local');
        Queue::fake();

        $this->post('/samples/in-verified')->assertRedirect();

        $case = Application::firstOrFail();
        $this->assertStringContainsString('Priya Sharma', $case->request_text);
        $this->assertCount(1, $case->documents);
        Queue::assertPushed(RunAgent::class);
        $this->post('/samples/does-not-exist')->assertNotFound();
    }

    public function test_requests_without_documents_or_with_wrong_files_are_rejected(): void
    {
        $this->post('/cases', ['request_text' => 'Verify this please'])->assertSessionHasErrors('documents');
        $this->post('/cases', [
            'request_text' => 'Verify this please',
            'documents' => [UploadedFile::fake()->create('script.exe', 10)],
        ])->assertSessionHasErrors('documents.0');
        $this->assertSame(0, Application::count());
    }
}
