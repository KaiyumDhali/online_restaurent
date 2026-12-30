<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('legacy_archive',function(Blueprint $t){
            $t->id(); $t->string('source_table',80); $t->unsignedBigInteger('row_number');
            $t->longText('payload'); $t->unique(['source_table','row_number']);
        });
        Schema::create('legacy_import_issues',function(Blueprint $t){
            $t->id(); $t->string('source_table',80); $t->string('source_id',100)->nullable();
            $t->text('reason'); $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('legacy_import_issues'); Schema::dropIfExists('legacy_archive');
    }
};