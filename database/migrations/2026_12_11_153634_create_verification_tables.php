<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One verification case: a plain-language request plus the uploaded documents.
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->text('request_text');
            $table->string('applicant_name')->nullable();
            $table->string('country', 2)->nullable(); // IN or ID, filled by the agent if not given
            $table->string('requester_email')->nullable(); // who receives the result
            $table->string('status')->default('queued'); // queued, running, awaiting_confirmation, needs_review, completed, failed
            $table->string('verdict')->nullable(); // verified, needs_review, mismatch
            $table->json('verdict_reasons')->nullable();
            $table->string('model')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime');
            $table->unsignedInteger('size');
            $table->string('kind')->nullable(); // marksheet, ijazah, transcript
            $table->json('extracted')->nullable();
            $table->timestamps();
        });

        // Every plan, tool call, question and error the agent produced, in order.
        Schema::create('agent_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('type'); // plan, tool, question, message, error
            $table->string('tool')->nullable();
            $table->text('reason')->nullable();
            $table->json('input')->nullable();
            $table->json('output')->nullable();
            $table->string('status')->default('ok'); // ok, failed, retried
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();
        });

        // Field-by-field comparison, decided by code, with the evidence beside it.
        Schema::create('checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('field');
            $table->string('document_value')->nullable();
            $table->string('registry_value')->nullable();
            $table->text('source_snippet')->nullable();
            $table->float('confidence')->nullable();
            $table->string('result'); // pass, warn, fail
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        // Nothing leaves without a human click: drafts wait here until approved.
        Schema::create('outbound_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('to');
            $table->string('subject');
            $table->text('body');
            $table->string('status')->default('draft'); // draft, sent, discarded
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor'); // user, agent, system
            $table->string('action');
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'outbound_emails', 'checks', 'agent_steps', 'documents', 'applications'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
