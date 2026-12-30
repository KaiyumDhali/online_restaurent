<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\RestaurantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
class WorkspacePagesTest extends TestCase {
    use RefreshDatabase;
    public function test_all_workspace_pages_render(): void {
        $u=User::factory()->create(); $this->actingAs($u);
        foreach(['/', '/documents/sale','/documents/purchase','/documents/purchase/new','/inventory','/movements','/stock/adjust','/stock/produce','/finance','/employee-entries','/asset-entries','/kitchen','/reports'] as $url) $this->get($url)->assertOk();
        foreach(array_keys(config('modules')) as $module) {
            $this->get('/records/'.$module)->assertOk();
            $this->get('/records/'.$module.'/new')->assertOk();
        }
    }
    public function test_repeated_document_request_returns_same_document(): void {
        $u=User::factory()->create();
        $p=DB::table('products')->insertGetId(['name'=>'Tea','purchase_price'=>5,'sale_price'=>10,'minimum_quantity'=>0,'saleable'=>1,'purchaseable'=>1,'producible'=>0]);
        $s=app(RestaurantService::class);
        $s->adjust(['product_id'=>$p,'quantity'=>1,'type'=>'Opening','date'=>'2026-12-23']);
        $data=['request_key'=>(string)Str::uuid(),'date'=>'2026-12-23','paid'=>10,'lines'=>[['product_id'=>$p,'quantity'=>1]]];
        $a=$s->document('sale',$data,$u->id); $b=$s->document('sale',$data,$u->id);
        $this->assertSame($a,$b); $this->assertDatabaseCount('documents',1); $this->assertEquals(0,$s->balance($p));
    }
}