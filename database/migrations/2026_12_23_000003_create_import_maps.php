<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('legacy_id_maps',function(Blueprint $t){
            $t->id(); $t->string('module',80); $t->string('legacy_id',100);
            $t->unsignedBigInteger('record_id'); $t->unique(['module','legacy_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('legacy_id_maps'); }
};