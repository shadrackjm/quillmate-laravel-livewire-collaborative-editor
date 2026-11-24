<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // a plain-text copy of the document for search and previews: PHP can't read the Yjs updates
        Schema::table('documents', function (Blueprint $table) {
            $table->longText('content_text')->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('content_text');
        });
    }
};
