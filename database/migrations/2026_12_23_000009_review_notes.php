<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('legacy_import_issues',function(Blueprint $t){
            $t->text('review_note')->nullable(); $t->timestamp('reviewed_at')->nullable();
        });
    }
    public function down(): void {
        Schema::table('legacy_import_issues',function(Blueprint $t){$t->dropColumn(['review_note','reviewed_at']);});
    }
};
