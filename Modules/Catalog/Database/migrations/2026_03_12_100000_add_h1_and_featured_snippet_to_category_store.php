<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('category_store', function (Blueprint $table) {
            if (! Schema::hasColumn('category_store', 'h1_override')) {
                $table->string('h1_override', 255)->nullable()->after('description_below');
            }
            if (! Schema::hasColumn('category_store', 'featured_snippet_paragraph')) {
                $table->text('featured_snippet_paragraph')->nullable()->after('h1_override');
            }
        });
    }

    public function down(): void
    {
        Schema::table('category_store', function (Blueprint $table) {
            if (Schema::hasColumn('category_store', 'featured_snippet_paragraph')) {
                $table->dropColumn('featured_snippet_paragraph');
            }
            if (Schema::hasColumn('category_store', 'h1_override')) {
                $table->dropColumn('h1_override');
            }
        });
    }
};
