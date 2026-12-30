<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('bank_statement_lines',function(Blueprint $t){
            $t->id(); $t->unsignedBigInteger('bank_id')->index(); $t->date('entry_date');
            $t->decimal('deposit',18,2)->default(0); $t->decimal('withdraw',18,2)->default(0);
            $t->string('reference')->nullable(); $t->text('description')->nullable();
            $t->string('import_key',64)->unique(); $t->unsignedBigInteger('matched_entry_id')->nullable()->unique();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('bank_statement_lines'); }
};
