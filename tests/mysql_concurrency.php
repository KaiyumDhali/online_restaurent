<?php
// Run only against the isolated restaurant_test MySQL database after migrations.
use App\Services\RestaurantService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if(config('database.default')!=='mysql' || DB::connection()->getDatabaseName()!=='restaurant_test') {
    fwrite(STDERR,"Requires the isolated restaurant_test MySQL database.\n"); exit(1);
}
$service=app(RestaurantService::class);
if(($argv[1]??'')==='worker') {
    try {
        $service->document('sale',['date'=>date('Y-m-d'),'paid'=>20,'lines'=>[['product_id'=>(int)$argv[2],'quantity'=>1]]],1);
        exit(0);
    } catch(\Illuminate\Validation\ValidationException $e) { exit(2); }
}
$p=DB::table('products')->insertGetId(['name'=>'Concurrency fixture '.uniqid(),'purchase_price'=>10,'sale_price'=>20,'minimum_quantity'=>0,'saleable'=>1,'purchaseable'=>1,'producible'=>0]);
$service->adjust(['product_id'=>$p,'quantity'=>10,'type'=>'Opening','date'=>date('Y-m-d')]);
$workers=[];
for($i=0;$i<12;$i++) {
    $w=new Process([PHP_BINARY,__FILE__,'worker',(string)$p]); $w->setTimeout(90); $w->start(); $workers[]=$w;
}
$success=0; $rejected=0;
foreach($workers as $w) {
    $code=$w->wait();
    if($code===0) $success++;
    elseif($code===2) $rejected++;
    else {fwrite(STDERR,$w->getErrorOutput()); exit(1);}
}
$balance=$service->balance($p);
echo "Committed: $success; insufficient stock: $rejected; remaining: $balance\n";
exit($success===10 && $rejected===2 && abs($balance)<0.00001?0:1);
