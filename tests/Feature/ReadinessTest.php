<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\RestaurantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
class ReadinessTest extends TestCase {
    use RefreshDatabase;
    public function test_bank_statement_import_and_matching(): void {
        $this->actingAs(User::factory()->create());
        $bank=DB::table('banks')->insertGetId(['name'=>'Bank']);
        $entry=DB::table('bank_book_entries')->insertGetId(['bank_id'=>$bank,'entry_date'=>'2026-01-01','deposit'=>100,'withdraw'=>0]);
        $csv=\Illuminate\Http\UploadedFile::fake()->createWithContent('statement.csv',"date,deposit,withdraw,reference,description\n2026-01-01,100,0,R1,Deposit\n");
        $this->post('/bank-statement/import',['bank_id'=>$bank,'file'=>$csv])->assertRedirect();
        $line=DB::table('bank_statement_lines')->first();
        $this->post('/bank-statement/'.$line->id.'/match',['entry_id'=>$entry])->assertRedirect();
        $this->assertDatabaseHas('bank_statement_lines',['id'=>$line->id,'matched_entry_id'=>$entry]);
        $this->post('/bank-statement/'.$line->id.'/unmatch')->assertRedirect();
        $this->assertDatabaseHas('bank_statement_lines',['id'=>$line->id,'matched_entry_id'=>null]);
        $this->get('/bank-statement')->assertOk();
        foreach(['purchase_return','bank','production_cost','asset','reservation','kitchen','customer','stock'] as $kind)
            $this->get('/reports?kind='.$kind)->assertOk();
    }
    public function test_partial_purchase_return_and_repeat(): void {
        $u=User::factory()->create();
        $p=DB::table('products')->insertGetId(['name'=>'Rice','purchase_price'=>10,'sale_price'=>20,'minimum_quantity'=>0]);
        $supplier=DB::table('suppliers')->insertGetId(['name'=>'Supplier']);
        $service=app(RestaurantService::class);
        $doc=$service->document('purchase',['date'=>'2026-01-01','party_id'=>$supplier,'discount'=>10,
            'lines'=>[['product_id'=>$p,'quantity'=>10,'price'=>10]]],$u->id);
        $line=DB::table('document_lines')->where('document_id',$doc)->first();
        $data=['request_key'=>(string)Str::uuid(),'date'=>'2026-01-02','lines'=>[['source_line_id'=>$line->id,'quantity'=>2]]];
        $ret=$service->returnPurchase($doc,$data,$u->id);
        $this->assertSame($ret,$service->returnPurchase($doc,$data,$u->id));
        $this->assertEquals(8,$service->balance($p));
        $this->assertDatabaseHas('documents',['id'=>$ret,'kind'=>'purchase_return','total'=>18]);
        $this->assertDatabaseHas('ledger_entries',['document_id'=>$ret,'debit'=>18]);
    }
    public function test_review_links_a_legacy_stock_row_without_reposting_stock(): void {
        $p=DB::table('products')->insertGetId(['name'=>'Rice','purchase_price'=>10,'sale_price'=>20,'minimum_quantity'=>0]);
        $doc=DB::table('documents')->insertGetId(['number'=>'LEG-P-1','kind'=>'purchase','document_date'=>'2026-01-01','subtotal'=>20,'total'=>20]);
        $stock=DB::table('stock_movements')->insertGetId(['product_id'=>$p,'type'=>'In','movement_date'=>'2026-01-01','quantity'=>2]);
        DB::table('legacy_id_maps')->insert(['module'=>'legacy_stock','legacy_id'=>'7','record_id'=>$stock]);
        DB::table('legacy_archive')->insert(['source_table'=>'Stock','row_number'=>1,'payload'=>json_encode([
            'StockID'=>7,'StockType'=>'In','StockInPerUnitPrice'=>10,'StockInTotalAmount'=>20
        ])]);
        $issue=DB::table('legacy_import_issues')->insertGetId(['source_table'=>'Stock','source_id'=>'7','reason'=>'No matching document']);
        $this->actingAs(User::factory()->create())->get('/legacy-issues/'.$issue)->assertOk();
        $this->post('/legacy-issues/'.$issue.'/resolve',['target'=>$doc,'note'=>'Verified against source'])->assertRedirect();
        $this->assertDatabaseHas('stock_movements',['id'=>$stock,'document_id'=>$doc]);
        $this->assertDatabaseHas('document_lines',['document_id'=>$doc,'quantity'=>2,'total'=>20]);
        $this->assertDatabaseCount('stock_movements',1);
    }
    public function test_bank_book_and_production_costs(): void {
        $u=User::factory()->create(); $this->actingAs($u);
        $bank=DB::table('banks')->insertGetId(['name'=>'Bank']);
        $title=DB::table('production_titles')->insertGetId(['name'=>'Fuel']);
        $this->post('/bank-book',['bank_id'=>$bank,'entry_date'=>'2026-12-01','deposit'=>100,'withdraw'=>0])->assertRedirect();
        $this->post('/production-costs',['title_id'=>$title,'entry_date'=>'2026-12-01','batch_no'=>'B1','amount'=>12])->assertRedirect();
        $this->get('/bank-book')->assertOk();
        $this->get('/production-costs')->assertOk();
        $this->get('/legacy-issues')->assertOk();
        $this->assertDatabaseHas('bank_book_entries',['bank_id'=>$bank,'deposit'=>100]);
        $this->assertDatabaseHas('production_cost_entries',['title_id'=>$title,'amount'=>12]);
    }
    public function test_import_dry_run_apply_and_repeat(): void {
        $file=tempnam(sys_get_temp_dir(),'restaurant-csv-');
        file_put_contents($file,"legacy_id,name\n10,Drinks\n");
        try {
            $this->assertSame(0,Artisan::call('restaurant:import',['module'=>'categories','file'=>$file]));
            $this->assertDatabaseCount('categories',0);
            $this->assertSame(0,Artisan::call('restaurant:import',['module'=>'categories','file'=>$file,'--apply'=>true]));
            $this->assertDatabaseHas('categories',['name'=>'Drinks']);
            $this->assertSame(0,Artisan::call('restaurant:import',['module'=>'categories','file'=>$file,'--apply'=>true]));
            $this->assertDatabaseCount('categories',1);
        } finally { unlink($file); }
    }
    public function test_entertainment_and_summary_reports(): void {
        $u=User::factory()->create(); $this->actingAs($u);
        $p=DB::table('products')->insertGetId(['name'=>'Tea','purchase_price'=>5,'sale_price'=>10,'minimum_quantity'=>0,'saleable'=>1,'purchaseable'=>1,'producible'=>0]);
        $customer=DB::table('customers')->insertGetId(['name'=>'Guest']);
        $this->get('/documents/entertainment/new')->assertOk();
        $this->post('/documents/entertainment',['request_key'=>(string)Str::uuid(),'date'=>'2026-12-23','party_id'=>$customer,'lines'=>[['product_id'=>$p,'quantity'=>1]]])->assertRedirect();
        $this->assertDatabaseHas('documents',['kind'=>'entertainment']);
        $this->assertDatabaseCount('ledger_entries',0);
        $this->assertDatabaseCount('stock_movements',0);
        foreach(['product','profit_daily','profit_monthly','entertainment'] as $kind) $this->get('/reports?kind='.$kind)->assertOk();
        $this->get('/workspace-users')->assertOk();
    }
    public function test_opening_and_collection_balance(): void {
        $u=User::factory()->create(); $this->actingAs($u);
        $id=DB::table('customers')->insertGetId(['name'=>'Customer']);
        $this->post("/ledger/customer/$id/opening",['date'=>'2026-12-01','amount'=>100,'direction'=>'Credit'])->assertRedirect();
        $this->post("/ledger/customer/$id",['date'=>'2026-12-02','amount'=>25,'payment_type'=>'Cash','reference'=>'R1'])->assertRedirect();
        $this->assertEquals(75,DB::table('ledger_entries')->where('party_type','customer')->where('party_id',$id)->sum('credit')-DB::table('ledger_entries')->where('party_type','customer')->where('party_id',$id)->sum('debit'));
        $this->post("/ledger/customer/$id/opening",['date'=>'2026-12-01','amount'=>100,'direction'=>'Credit'])->assertStatus(422);
    }
}
