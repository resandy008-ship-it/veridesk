<?php

namespace Tests\Unit;

use App\Agent\SelfCheck;
use App\Agent\Verifier;
use PHPUnit\Framework\TestCase;

class VerifierRulesTest extends TestCase
{
    public function test_names_are_compared_without_case_punctuation_or_word_order(): void
    {
        $this->assertSame(100, Verifier::nameScore('Kumar Rahul', 'RAHUL KUMAR'));
        $this->assertSame('pass', Verifier::nameRule('Priya Sharma', 'PRIYA SHARMA', 'x')[0]);
        $this->assertSame('warn', Verifier::nameRule('Siti Rahma', 'Siti Rahmawati', 'x')[0]);
        $this->assertSame('fail', Verifier::nameRule('Rahul Verma', 'Rohan Verma', 'x')[0]);
    }

    public function test_numbers_are_read_from_printed_values(): void
    {
        $this->assertSame(3.81, SelfCheck::number('3,81'));
        $this->assertSame(1988.0, SelfCheck::number('1988 / 2400'));
        $this->assertSame(8.9, SelfCheck::number('8.9 / 10'));
        $this->assertNull(SelfCheck::number('n/a'));
    }

    public function test_self_checks_catch_a_wrong_sum_a_bad_number_and_low_confidence(): void
    {
        $field = fn ($value, $confidence = 0.99) => ['value' => $value, 'confidence' => $confidence, 'source' => null];
        $issues = SelfCheck::run([
            'document_type' => 'marksheet',
            'country' => 'IN',
            'legible' => true,
            'fields' => [
                'document_number' => $field('KU23-1O4582'),
                'total_marks' => $field('1728'),
                'full_name' => $field('Priya Sharma', 0.4),
            ],
            'subjects' => [['marks' => 600], ['marks' => 600], ['marks' => 428]],
        ]);

        $this->assertEqualsCanonicalizing(['number_format', 'marks_sum', 'low_confidence'], array_column($issues, 'code'));
    }

    public function test_a_non_academic_document_stops_further_checks(): void
    {
        $issues = SelfCheck::run(['document_type' => 'other', 'country' => 'ID', 'legible' => true, 'fields' => [], 'subjects' => []]);

        $this->assertSame(['not_academic'], array_column($issues, 'code'));
    }
}
