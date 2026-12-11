<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('source')->default('officer')->after('uuid'); // officer, sample, eval
        });

        // One run of every sample case, scored against the verdict a careful human would reach.
        Schema::create('eval_runs', function (Blueprint $table) {
            $table->id();
            $table->string('status')->default('running'); // running, done, failed
            $table->unsignedSmallInteger('total')->default(0);
            $table->unsignedSmallInteger('correct')->default(0);
            $table->json('results')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eval_runs');
        Schema::table('applications', fn (Blueprint $table) => $table->dropColumn('source'));
    }
};
