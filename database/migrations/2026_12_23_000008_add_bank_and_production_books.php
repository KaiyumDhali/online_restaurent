<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('bank_book_entries',function(Blueprint $t){
            $t->id(); $t->unsignedBigInteger('bank_id')->index(); $t->date('entry_date');
            $t->decimal('deposit',18,2)->default(0); $t->decimal('withdraw',18,2)->default(0);
            $t->boolean('initial')->default(false); $t->string('reference')->nullable();
            $t->text('remarks')->nullable(); $t->timestamps();
        });
        Schema::create('production_cost_entries',function(Blueprint $t){
            $t->id(); $t->unsignedBigInteger('title_id')->index(); $t->date('entry_date');
            $t->string('batch_no')->nullable(); $t->decimal('amount',18,2); $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('production_cost_entries'); Schema::dropIfExists('bank_book_entries');
    }
};
