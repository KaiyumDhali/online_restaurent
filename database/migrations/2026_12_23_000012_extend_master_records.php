<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if(!Schema::hasColumn('company','logo_path')) Schema::table('company',function(Blueprint $t){$t->string('logo_path')->nullable();});
        if(!Schema::hasColumn('company','logo_path')) Schema::table('company',function(Blueprint $t){$t->string('logo_path')->nullable();});
        if(!Schema::hasTable('asset_subcategories')) Schema::create('asset_subcategories',function(Blueprint $t){
            $t->id(); $t->string('name',190); $t->unsignedBigInteger('category_id')->nullable()->index(); $t->timestamps();
        });
        foreach(['products','assets','employees','company'] as $table) foreach(array_slice(config('modules.'.$table),1) as $field) {
            [$name,$type]=explode(':',rtrim($field,'?'),2);
            if(Schema::hasColumn($table,$name)) continue;
            Schema::table($table,function(Blueprint $t) use($name,$type) {
                if(str_starts_with($type,'ref(')) $t->unsignedBigInteger($name)->nullable()->index();
                elseif($type==='m') $t->decimal($name,18,2)->nullable();
                elseif($type==='q') $t->decimal($name,18,3)->nullable();
                elseif($type==='b') $t->boolean($name)->default($name==='active');
                elseif($type==='dt') $t->dateTime($name)->nullable();
                elseif($type==='text') $t->text($name)->nullable();
                else $t->string($name,190)->nullable();
            });
        }
    }
    public function down(): void {
        // Configured master fields may also be created by the initial migration.
    }
};
