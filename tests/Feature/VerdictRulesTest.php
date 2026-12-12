<?php

namespace Tests\Feature;

use App\Agent\EmailDrafter;
use App\Agent\Verifier;
use App\Models\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerdictRulesTest extends TestCase
{
    use RefreshDatabase;

    private function reading(string $type): array
    {
        $field = fn ($value) => ['value' => $value, 'confidence' => 0.99, 'source' => null];

        return ['document_type' => $type, 'country' => 'ID', 'legible' => true, 'subjects' => [], 'self_checks' => [],
            'fields' => ['document_number' => $field('UNR-2021-0004411'), 'full_name' => $field('Hendra Wijaya')]];
    }

    public function test_a_number_missing_from_the_registry_goes_to_a_person_not_to_mismatch(): void
    {
        $case = Application::create(['request_text' => 'x']);

        $this->assertSame('needs_review', Verifier::verify($case, $this->reading('diploma'), null, ['searched' => true])['verdict']);
    }

    public function test_a_school_certificate_is_not_judged_against_the_university_registry(): void
    {
        $case = Application::create(['request_text' => 'x']);
        $result = Verifier::verify($case, $this->reading('school'), null);

        $this->assertSame('needs_review', $result['verdict']);
        $this->assertStringContainsString('school certificate', $result['reasons'][0]);
    }

    public function test_the_email_speaks_the_reply_language_and_keeps_officer_notes_inside(): void
    {
        $case = Application::create(['request_text' => 'x', 'applicant_name' => 'Hendra Wijaya']);
        $case->documents()->create(['path' => 'x.png', 'original_name' => 'x.png', 'mime' => 'image/png', 'size' => 1, 'kind' => 'diploma']);
        Verifier::verify($case, $this->reading('diploma'), null, ['searched' => true]);

        $body = EmailDrafter::draft($case->fresh(), 'hr@acme.example', 'id')->body;

        $this->assertStringContainsString('memeriksa ijazah atas nama Hendra Wijaya', $body);
        $this->assertStringContainsString('tidak ditemukan di registry', $body);
        $this->assertStringNotContainsString('forged', $body);
    }

    public function test_name_and_number_alone_are_not_enough_for_verified(): void
    {
        $case = Application::create(['request_text' => 'x']);
        $record = ['country' => 'ID', 'number' => 'UNR-2021-0004411', 'full_name' => 'Hendra Wijaya', 'date_of_birth' => '2000-01-01',
            'institution' => 'Universitas Nusantara Raya (fictional)', 'graduation_year' => 2021, 'cgpa' => 3.55, 'cgpa_scale' => 4, 'status' => 'conferred'];

        $this->assertSame('needs_review', Verifier::verify($case, $this->reading('diploma'), $record)['verdict']);
    }

    public function test_the_email_gives_the_values_that_differ(): void
    {
        $case = Application::create(['request_text' => 'x', 'applicant_name' => 'Rahul Verma', 'verdict' => 'mismatch']);
        $case->documents()->create(['path' => 'x.png', 'original_name' => 'x.png', 'mime' => 'image/png', 'size' => 1, 'kind' => 'marksheet']);
        $case->checks()->create(['field' => 'total_marks', 'document_value' => '1988', 'registry_value' => '1488', 'result' => 'fail', 'reason' => 'x']);
        $case->checks()->create(['field' => 'requested_name', 'document_value' => 'Rohan Verma', 'result' => 'fail', 'reason' => 'x']);

        $body = EmailDrafter::draft($case, 'hr@acme.example')->body;

        $this->assertStringContainsString('Result: Mismatch.', $body);
        $this->assertStringContainsString('Total marks: the document says 1988, the registry says 1488', $body);
        $this->assertStringContainsString('The name on the document is not the name in the request.', $body);
    }

    public function test_an_unchecked_file_gets_an_honest_email_and_reviewers_see_numbers_masked(): void
    {
        $case = Application::create(['request_text' => 'x', 'applicant_name' => 'Rina Kusumawati', 'verdict' => 'needs_review']);
        $case->documents()->create(['path' => 'x.png', 'original_name' => 'x.png', 'mime' => 'image/png', 'size' => 1, 'kind' => 'school']);

        $this->assertStringContainsString('tidak dapat dicek ke registrar', EmailDrafter::draft($case, 'hr@acme.example', 'id')->body);

        $this->actingAs(\App\Models\User::factory()->create(['role' => 'reviewer']));
        $this->assertSame('Look up KU•••••••82, born 20••••••17.', \App\Support\Mask::text('Look up KU23-104582, born 2001-04-17.'));
    }
}
