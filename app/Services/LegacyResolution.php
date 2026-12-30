<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class LegacyResolution {
    public function source(object $issue): array {
        $key=$issue->source_table.'ID';
        foreach(DB::table('legacy_archive')->where('source_table',$issue->source_table)->orderBy('id')->cursor() as $entry) {
            $row=json_decode($entry->payload,true)??[];
            if(isset($row[$key]) && (string)$row[$key]===(string)$issue->source_id) return $row;
        }
        throw ValidationException::withMessages(['issue'=>'Original archive row was not found.']);
    }
    public function resolve(int $issueId,int $target,?string $date,string $note): void {
        DB::transaction(function() use($issueId,$target,$date,$note) {
            $issue=DB::table('legacy_import_issues')->where('id',$issueId)->lockForUpdate()->first();
            abort_unless($issue,404);
            if($issue->reviewed_at) throw ValidationException::withMessages(['issue'=>'This item already has a review note.']);
            $row=$this->source($issue);
            $map=function(string $module,$old) {
                return DB::table('legacy_id_maps')->where('module',$module)->where('legacy_id',(string)$old)->value('record_id');
            };
            if($issue->source_table==='Stock') {
                $stockId=$map('legacy_stock',$issue->source_id);
                $stock=DB::table('stock_movements')->where('id',$stockId)->lockForUpdate()->first();
                $kind=match($row['StockType']??'') {'Out'=>'sale','In'=>'purchase',default=>null};
                $doc=DB::table('documents')->where('id',$target)->where('kind',$kind)->first();
                if(!$stock || $stock->document_id || !$kind || !$doc || !str_starts_with($doc->number,'LEG-'))
                    throw ValidationException::withMessages(['target'=>'Choose an unlinked historical movement and a matching historical document.']);
                $qty=abs((float)$stock->quantity);
                if($qty<=0) throw ValidationException::withMessages(['target'=>'A zero-quantity movement cannot create a line.']);
                $price=$kind==='sale'?($row['StockOutPerUnitPrice']??0):($row['StockInPerUnitPrice']??0);
                $total=$kind==='sale'?($row['StockOutTotalAmount']??0):($row['StockInTotalAmount']??0);
                DB::table('stock_movements')->where('id',$stockId)->update(['document_id'=>$target,'updated_at'=>now()]);
                DB::table('document_lines')->insert(['document_id'=>$target,'product_id'=>$stock->product_id,
                    'quantity'=>$qty,'price'=>$price,'total'=>$total,'created_at'=>now(),'updated_at'=>now()]);
            } elseif(in_array($issue->source_table,['CustomerLedger','SupplierLedger'],true)) {
                $customer=$issue->source_table==='CustomerLedger'; $type=$customer?'customer':'supplier';
                abort_unless(DB::table($customer?'customers':'suppliers')->where('id',$target)->exists(),404);
                $entryDate=$date?:substr((string)($row[$issue->source_table.'Date']??''),0,10);
                if(!$entryDate) throw ValidationException::withMessages(['date'=>'Enter the original posting date.']);
                $old=$map('legacy_'.strtolower($issue->source_table),$issue->source_id);
                if($old) throw ValidationException::withMessages(['target'=>'This ledger row is already mapped.']);
                $id=DB::table('ledger_entries')->insertGetId(['party_type'=>$type,'party_id'=>$target,
                    'entry_date'=>$entryDate,'debit'=>$row['Debit']??0,'credit'=>$row['Credit']??0,
                    'payment_type'=>$row['PaymentType']??'Legacy','remarks'=>trim(($row['Remarks']??'').' / legacy invoice '.($row['InvoiceNo']??'')),
                    'created_at'=>now(),'updated_at'=>now()]);
                DB::table('legacy_id_maps')->insert(['module'=>'legacy_'.strtolower($issue->source_table),
                    'legacy_id'=>(string)$issue->source_id,'record_id'=>$id]);
            } elseif(in_array($issue->source_table,['Sales','Purchase'],true)) {
                $sale=$issue->source_table==='Sales';
                abort_unless(DB::table($sale?'customers':'suppliers')->where('id',$target)->exists(),404);
                $id=$map($sale?'legacy_sales':'legacy_purchases',$issue->source_id);
                $doc=DB::table('documents')->where('id',$id)->lockForUpdate()->first();
                if(!$doc || $doc->party_id) throw ValidationException::withMessages(['target'=>'Document already has a party or is missing.']);
                DB::table('documents')->where('id',$id)->update(['party_id'=>$target,'updated_at'=>now()]);
            } else throw ValidationException::withMessages(['issue'=>'This issue requires manual review.']);
            DB::table('legacy_import_issues')->where('id',$issueId)->update([
                'review_note'=>$note,'reviewed_at'=>now(),'updated_at'=>now()
            ]);
        },3);
    }
}
