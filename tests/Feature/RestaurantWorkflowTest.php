<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\RestaurantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
class RestaurantWorkflowTest extends TestCase {
    use RefreshDatabase;
    private function product(string $name,bool $producible=false): int {
        return DB::table('products')->insertGetId(['name'=>$name,'purchase_price'=>10,'sale_price'=>20,'minimum_quantity'=>0,'saleable'=>1,'purchaseable'=>1,'producible'=>$producible]);
    }
    public function test_purchase_and_sale_post_stock_and_ledgers(): void {
        $user=User::factory()->create(); $p=$this->product('Rice');
        $supplier=DB::table('suppliers')->insertGetId(['name'=>'Supplier']);
        $customer=DB::table('customers')->insertGetId(['name'=>'Customer']);
        $s=app(RestaurantService::class);
        $s->document('purchase',['date'=>'2026-12-23','party_id'=>$supplier,'paid'=>50,'lines'=>[['product_id'=>$p,'quantity'=>10]]],$user->id);
        $id=$s->document('sale',['date'=>'2026-12-23','party_id'=>$customer,'paid'=>20,'vat_rate'=>5,'kitchen'=>true,'lines'=>[['product_id'=>$p,'quantity'=>2]]],$user->id);
        $this->assertEquals(8,$s->balance($p));
        $this->assertEquals(42,DB::table('documents')->where('id',$id)->value('total'));
        $this->assertEquals(22,DB::table('ledger_entries')->where('party_type','customer')->sum('credit')-DB::table('ledger_entries')->where('party_type','customer')->sum('debit'));
        $this->assertEquals(50,DB::table('ledger_entries')->where('party_type','supplier')->sum('credit')-DB::table('ledger_entries')->where('party_type','supplier')->sum('debit'));
        $this->assertDatabaseHas('kitchen_orders',['document_id'=>$id]);
        $this->assertDatabaseCount('document_lines',2);
        $this->assertDatabaseHas('documents',['number'=>'INV000001']);
        $this->actingAs($user)->get('/invoice/'.$id)->assertOk();
    }
    public function test_failed_sale_rolls_back(): void {
        $u=User::factory()->create(); $p=$this->product('Rice');
        try { app(RestaurantService::class)->document('sale',['date'=>'2026-12-23','lines'=>[['product_id'=>$p,'quantity'=>1]]],$u->id); $this->fail('Expected validation error'); }
        catch(ValidationException $e) { $this->assertDatabaseCount('documents',0); $this->assertDatabaseCount('stock_movements',0); }
    }
    public function test_production_consumes_fractional_ingredients(): void {
        $i=$this->product('Flour'); $p=$this->product('Bread',true); $s=app(RestaurantService::class);
        $s->adjust(['product_id'=>$i,'quantity'=>10,'type'=>'Opening','date'=>'2026-12-23']);
        DB::table('recipes')->insert(['name'=>'Bread recipe','product_id'=>$p,'ingredient_id'=>$i,'quantity'=>0.125]);
        $s->produce(['product_id'=>$p,'quantity'=>3,'date'=>'2026-12-23']);
        $this->assertEquals(9.625,$s->balance($i)); $this->assertEquals(3,$s->balance($p));
    }
    public function test_pages_and_master_data(): void {
        $u=User::factory()->create();
        $this->actingAs($u)->post('/records/categories',['name'=>'Drinks','sales_category'=>1])->assertRedirect();
        $this->actingAs($u)->get('/records/categories')->assertOk();
        $this->actingAs($u)->get('/documents/sale/new')->assertOk();
        $this->actingAs($u)->get('/inventory')->assertOk();
        $this->actingAs($u)->get('/reports')->assertOk();
    }
}