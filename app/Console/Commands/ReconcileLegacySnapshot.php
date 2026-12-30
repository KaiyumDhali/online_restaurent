<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class ReconcileLegacySnapshot extends Command {
    protected $signature='restaurant:reconcile-legacy {--strict : Return failure for differences or unmapped rows}';
    protected $description='Compare archived desktop totals with mapped web postings';
    public function handle(): int {
        $maps=DB::table('legacy_id_maps')->get()->groupBy('module');
        $map=fn($module)=>($maps->get($module)??collect())->pluck('record_id','legacy_id');
        $stockMap=$map('legacy_stock'); $productMap=$map('products');
        $stock=DB::table('stock_movements')->get()->keyBy('id');
        $differences=[]; $unmapped=[]; $sourceTotals=[]; $targetTotals=[];
        $read=function(string $table) {
            foreach(DB::table('legacy_archive')->where('source_table',$table)->orderBy('id')->cursor() as $r)
                yield json_decode($r->payload,true)??[];
        };
        $units=fn($n,$scale)=>(int)round((float)($n??0)*$scale);
        foreach($read('Stock') as $r) {
            $old=$r['StockID']; $product=$r['ProductID']??0;
            $qty=$units($r['StockInQuantity']??0,1000)-$units($r['StockOutQuantity']??0,1000);
            $sourceTotals[$product]=($sourceTotals[$product]??0)+$qty;
            $s=$stock[$stockMap[$old]??0]??null;
            if(!$s) {$unmapped[]="Stock:$old";continue;}
            $targetQty=$units($s->quantity,1000);
            $targetTotals[$product]=($targetTotals[$product]??0)+$targetQty;
            if($targetQty!==$qty || (int)$s->product_id!==(int)($productMap[$product]??0)) $differences[]="Stock:$old";
        }
        $this->line('Source stock quantity: '.number_format(array_sum($sourceTotals)/1000,3,'.',''));
        $this->line('Mapped stock quantity: '.number_format(array_sum($targetTotals)/1000,3,'.',''));
        foreach(['CustomerLedger','SupplierLedger'] as $table) {
            $ids=$map('legacy_'.strtolower($table)); $entries=DB::table('ledger_entries')->get()->keyBy('id');
            $sourceDebit=$sourceCredit=$targetDebit=$targetCredit=0;
            foreach($read($table) as $r) {
                $old=$r[$table.'ID']; $debit=$units($r['Debit']??0,100); $credit=$units($r['Credit']??0,100);
                $sourceDebit+=$debit; $sourceCredit+=$credit;
                $entry=$entries[$ids[$old]??0]??null;
                if(!$entry) {$unmapped[]="$table:$old";continue;}
                $td=$units($entry->debit,100); $tc=$units($entry->credit,100);
                $targetDebit+=$td; $targetCredit+=$tc;
                if($td!==$debit || $tc!==$credit) $differences[]="$table:$old";
            }
            $this->line("$table source debit/credit: ".number_format($sourceDebit/100,2).' / '.number_format($sourceCredit/100,2));
            $this->line("$table mapped debit/credit: ".number_format($targetDebit/100,2).' / '.number_format($targetCredit/100,2));
        }
        $this->line('Unmapped source rows: '.count($unmapped));
        $this->line('Changed mapped rows: '.count($differences));
        foreach(array_merge($unmapped,$differences) as $id) $this->line($id);
        return $this->option('strict') && ($unmapped || $differences)?1:0;
    }
}
