<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Answer options can hold an embedded (base64) figural image; TEXT stops at 64 KB.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['question_options', 'skb_question_options'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->mediumText('content')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        foreach (['question_options', 'skb_question_options'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->text('content')->nullable()->change();
            });
        }
    }
};
