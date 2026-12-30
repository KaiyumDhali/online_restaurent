<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class FloorTest extends TestCase {
    use RefreshDatabase;
    public function test_floor_dashboard_and_kitchen_show_live_data(): void {
        $this->actingAs(User::factory()->create());
        DB::table('dining_tables')->insert(['name'=>'T1','active'=>1]);
        DB::table('kitchen_orders')->insert(['number'=>'K1','product_id'=>DB::table('products')->insertGetId(['name'=>'Rice','purchase_price'=>1,'sale_price'=>2,'minimum_quantity'=>5,'active'=>1]),'quantity'=>1,'table_name'=>'T1','status'=>'Pending']);
        $this->get('/tables')->assertOk()->assertSee('Order in kitchen');
        $this->get('/')->assertOk()->assertSee('Rice');
        $this->get('/kitchen')->assertOk()->assertSee('Mark preparing');
    }
}
