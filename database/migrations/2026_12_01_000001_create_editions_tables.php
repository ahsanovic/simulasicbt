<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Question editions (e.g. "2026-1", "2026-2").
 *
 * A question can belong to several editions (reused across periods without
 * copying). An event picks one edition; an event without one keeps the old
 * behaviour (every active question). All existing questions, including
 * inactive and soft-deleted ones, go into edition 2026-1, and all existing
 * events keep drawing from the same set as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editions', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedSmallInteger('sequence');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->unique(['year', 'sequence']);
        });

        Schema::create('edition_question', function (Blueprint $table) {
            $table->foreignId('edition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();

            $table->primary(['edition_id', 'question_id']);
            $table->index('question_id');
        });

        Schema::create('edition_skb_question', function (Blueprint $table) {
            $table->foreignId('edition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skb_question_id')->constrained()->cascadeOnDelete();

            $table->primary(['edition_id', 'skb_question_id']);
            $table->index('skb_question_id');
        });

        Schema::table('events', function (Blueprint $table) {
            // Restrict: deleting an edition must not silently turn events back
            // into "every active question".
            $table->foreignId('edition_id')->nullable()->after('exam_id')->constrained('editions')->restrictOnDelete();
        });

        $now = now();
        $editionId = DB::table('editions')->insertGetId([
            'year' => 2026, 'sequence' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);

        DB::statement('INSERT INTO edition_question (edition_id, question_id) SELECT ?, id FROM questions', [$editionId]);
        DB::statement('INSERT INTO edition_skb_question (edition_id, skb_question_id) SELECT ?, id FROM skb_questions', [$editionId]);

        // Existing events drew from every active question, which is exactly
        // the content of this edition right now.
        DB::table('events')->update(['edition_id' => $editionId]);
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('edition_id');
        });

        Schema::dropIfExists('edition_skb_question');
        Schema::dropIfExists('edition_question');
        Schema::dropIfExists('editions');
    }
};
