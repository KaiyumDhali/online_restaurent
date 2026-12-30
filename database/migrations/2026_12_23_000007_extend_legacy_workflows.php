<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        $fields=[
            'reservations'=>['ends_at'=>'dateTime','unit_price'=>'decimal','discount'=>'decimal','remarks'=>'text'],
            'reservation_settings'=>['type'=>'string','price'=>'decimal','discount'=>'decimal','description'=>'text'],
            'products'=>['image_path'=>'string','taxable'=>'boolean','kitchen_item'=>'boolean','consumable'=>'boolean'],
            'documents'=>['vat_rate'=>'decimal'],
        ];
        foreach($fields as $table=>$columns) foreach($columns as $name=>$type) {
            if(Schema::hasColumn($table,$name)) continue;
            Schema::table($table,function(Blueprint $t) use($name,$type) {
                if($type==='decimal') $t->decimal($name,18,2)->nullable();
                else $t->$type($name)->nullable();
            });
        }
    }
    public function down(): void {
        // Fields can also be created by the configurable master-data migration.
    }
};
