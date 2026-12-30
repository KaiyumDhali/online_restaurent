<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('documents',function(Blueprint $t){$t->string('request_key',36)->nullable()->unique();});
        Schema::create('asset_entries',function(Blueprint $t){
            $t->id(); $t->unsignedBigInteger('asset_id')->index(); $t->date('entry_date');
            $t->string('type'); $t->decimal('quantity',18,3); $t->decimal('amount',18,2);
            $t->text('remarks')->nullable(); $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('asset_entries');
        Schema::table('documents',function(Blueprint $t){$t->dropUnique(['request_key']);$t->dropColumn('request_key');});
    }
};