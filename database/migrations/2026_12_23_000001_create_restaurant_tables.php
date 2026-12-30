<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        foreach (config('modules') as $table => $definition) {
            Schema::create($table, function (Blueprint $t) use ($definition) {
                $t->id();
                foreach (array_slice($definition, 1) as $field) {
                    [$name,$type] = explode(':', rtrim($field,'?'), 2);
                    $nullable = str_ends_with($field,'?');
                    if (str_starts_with($type,'ref(')) $col=$t->unsignedBigInteger($name)->index();
                    else $col=match($type) {
                        'm' => $t->decimal($name,18,2),
                        'q' => $t->decimal($name,18,3),
                        'b' => $t->boolean($name)->default($name==='active'),
                        'dt' => $t->dateTime($name),
                        'text' => $t->text($name),
                        default => $t->string($name,190),
                    };
                    if ($nullable) $col->nullable();
                }
                $t->timestamps();
            });
        }
        Schema::create('number_counters', function(Blueprint $t){$t->string('name')->primary(); $t->unsignedBigInteger('value');});
        Schema::create('documents', function(Blueprint $t){
            $t->id(); $t->string('number')->unique(); $t->string('kind')->index();
            $t->date('document_date'); $t->unsignedBigInteger('party_id')->nullable()->index();
            $t->decimal('subtotal',18,2); $t->decimal('discount',18,2)->default(0);
            $t->decimal('vat',18,2)->default(0); $t->decimal('total',18,2);
            $t->decimal('paid',18,2)->default(0); $t->string('reference')->nullable();
            $t->string('table_name')->nullable(); $t->string('waiter')->nullable();
            $t->text('remarks')->nullable(); $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
        });
        Schema::create('document_lines', function(Blueprint $t){
            $t->id(); $t->unsignedBigInteger('document_id')->index();
            $t->unsignedBigInteger('product_id')->index(); $t->decimal('quantity',18,3);
            $t->decimal('price',18,2); $t->decimal('total',18,2); $t->timestamps();
        });
        Schema::create('stock_movements', function(Blueprint $t){
            $t->id(); $t->unsignedBigInteger('product_id')->index();
            $t->unsignedBigInteger('location_id')->nullable(); $t->unsignedBigInteger('document_id')->nullable()->index();
            $t->string('type'); $t->date('movement_date'); $t->decimal('quantity',18,3);
            $t->decimal('unit_cost',18,2)->default(0); $t->text('remarks')->nullable(); $t->timestamps();
        });
        Schema::create('ledger_entries', function(Blueprint $t){
            $t->id(); $t->string('party_type'); $t->unsignedBigInteger('party_id');
            $t->unsignedBigInteger('document_id')->nullable()->index(); $t->date('entry_date');
            $t->decimal('debit',18,2)->default(0); $t->decimal('credit',18,2)->default(0);
            $t->string('payment_type')->nullable(); $t->text('remarks')->nullable();
            $t->index(['party_type','party_id']); $t->timestamps();
        });
        Schema::create('finance_entries', function(Blueprint $t){
            $t->id(); $t->string('type'); $t->date('entry_date'); $t->unsignedBigInteger('title_id')->nullable();
            $t->unsignedBigInteger('bank_id')->nullable(); $t->decimal('amount',18,2);
            $t->text('remarks')->nullable(); $t->timestamps();
        });
        Schema::create('employee_entries', function(Blueprint $t){
            $t->id(); $t->unsignedBigInteger('employee_id')->index(); $t->date('entry_date');
            $t->string('type'); $t->decimal('debit',18,2)->default(0); $t->decimal('credit',18,2)->default(0);
            $t->text('remarks')->nullable(); $t->timestamps();
        });
        Schema::create('kitchen_orders', function(Blueprint $t){
            $t->id(); $t->string('number')->unique(); $t->unsignedBigInteger('document_id')->nullable();
            $t->unsignedBigInteger('product_id'); $t->decimal('quantity',18,3);
            $t->string('table_name')->nullable(); $t->string('status')->default('Pending'); $t->timestamps();
        });
    }
    public function down(): void {
        foreach (['kitchen_orders','employee_entries','finance_entries','ledger_entries','stock_movements','document_lines','documents','number_counters'] as $table) Schema::dropIfExists($table);
        foreach (array_reverse(array_keys(config('modules'))) as $table) Schema::dropIfExists($table);
    }
};
