<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('documents',function(Blueprint $t){$t->unsignedBigInteger('parent_document_id')->nullable()->index();});
        Schema::table('document_lines',function(Blueprint $t){$t->unsignedBigInteger('source_line_id')->nullable()->index();});
    }
    public function down(): void {
        Schema::table('document_lines',function(Blueprint $t){$t->dropIndex(['source_line_id']);$t->dropColumn('source_line_id');});
        Schema::table('documents',function(Blueprint $t){$t->dropIndex(['parent_document_id']);$t->dropColumn('parent_document_id');});
    }
};
