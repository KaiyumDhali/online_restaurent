<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class CheckRestaurantData extends Command {
    protected $signature='restaurant:check';
    protected $description='Review posting and inventory exceptions without changing records';
    public function handle(): int {
        $checks=[
            'Negative product balances'=>DB::table('stock_movements')->select('product_id')->groupBy('product_id')->havingRaw('SUM(quantity) < 0')->get()->count(),
            'Stock rows with missing products'=>DB::table('stock_movements as s')->leftJoin('products as p','p.id','=','s.product_id')->whereNull('p.id')->count(),
            'Document lines with missing products'=>DB::table('document_lines as l')->leftJoin('products as p','p.id','=','l.product_id')->whereNull('p.id')->count(),
            'Sales without lines'=>DB::table('documents as d')->where('kind','sale')->whereNotExists(function($q){$q->selectRaw('1')->from('document_lines as l')->whereColumn('l.document_id','d.id');})->count(),
            'Purchases without lines'=>DB::table('documents as d')->where('kind','purchase')->whereNotExists(function($q){$q->selectRaw('1')->from('document_lines as l')->whereColumn('l.document_id','d.id');})->count(),
            'Party documents without ledger'=>DB::table('documents as d')->whereIn('kind',['sale','purchase'])->whereNotNull('party_id')->whereNotExists(function($q){$q->selectRaw('1')->from('ledger_entries as l')->whereColumn('l.document_id','d.id')->where('l.payment_type','Invoice');})->count(),
            'Customer ledger entries with missing party'=>DB::table('ledger_entries as l')->leftJoin('customers as c','c.id','=','l.party_id')->where('l.party_type','customer')->whereNull('c.id')->count(),
            'Supplier ledger entries with missing party'=>DB::table('ledger_entries as l')->leftJoin('suppliers as s','s.id','=','l.party_id')->where('l.party_type','supplier')->whereNull('s.id')->count(),
        ];
        foreach($checks as $label=>$count) $this->line($label.': '.$count);
        return array_sum($checks)>0?1:0;
    }
}