<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class RestaurantService {
    private function number(string $prefix): string {
        DB::table('number_counters')->insertOrIgnore(['name'=>$prefix,'value'=>0]);
        $row=DB::table('number_counters')->where('name',$prefix)->lockForUpdate()->first();
        $next=$row->value+1;
        DB::table('number_counters')->where('name',$prefix)->update(['value'=>$next]);
        return $prefix.str_pad((string)$next,6,'0',STR_PAD_LEFT);
    }
    public function balance(int $product,?int $location=null): float {
        $q=DB::table('stock_movements')->where('product_id',$product);
        if($location!==null) $q->where('location_id',$location);
        return (float)$q->sum('quantity');
    }
    private function money(float $n): float { return round($n,2); }
    private function movement(int $product,float $qty,string $type,string $date,?int $doc,float $cost=0,?int $location=null): void {
        DB::table('stock_movements')->insert(['product_id'=>$product,'quantity'=>$qty,'type'=>$type,'movement_date'=>$date,'document_id'=>$doc,'unit_cost'=>$cost,'location_id'=>$location,'created_at'=>now(),'updated_at'=>now()]);
    }
    public function document(string $kind,array $data,int $user): int {
        return DB::transaction(function() use ($kind,$data,$user) {
            $entertain=$kind==='entertainment'; $sale=$kind!=='purchase'; $date=$data['date']; $lines=[]; $subtotal=0;
            $ids=array_unique(array_column($data['lines'],'product_id')); sort($ids);
            $products=DB::table('products')->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if (!empty($data['request_key'])) {
                $existing=DB::table('documents')->where('request_key',$data['request_key'])->lockForUpdate()->first();
                if ($existing) return (int)$existing->id;
            }
            $needed=[];
            foreach ($data['lines'] as $line) {
                $id=(int)$line['product_id']; $product=$products->get($id);
                if (!$product) throw ValidationException::withMessages(['lines'=>'Product no longer exists.']);
                $qty=(float)$line['quantity'];
                $price=(float)($line['price'] ?? ($sale ? $product->sale_price : $product->purchase_price));
                $total=$this->money($qty*$price); $subtotal+=$total;
                $lines[]=compact('id','qty','price','total','product');
                $needed[$id]=($needed[$id]??0)+$qty;
            }
            if ($sale && !$entertain) {
                foreach ($needed as $id=>$qty) {
                    if (!$products[$id]->producible && $this->balance($id,$data['location_id']??null)+0.00001<$qty)
                        throw ValidationException::withMessages(['lines'=>"Insufficient stock for product $id."]);
                }
            }
            $discount=$this->money((float)($data['discount']??0));
            if ($discount>$subtotal) throw ValidationException::withMessages(['discount'=>'Discount exceeds subtotal.']);
            $vat=$sale?$this->money(($subtotal-$discount)*(float)($data['vat_rate']??0)/100):0;
            $total=$this->money($subtotal-$discount+$vat); $paid=$this->money((float)($data['paid']??0));
            if ($paid>$total) throw ValidationException::withMessages(['paid'=>'Payment exceeds total.']);
            if ($sale && $paid<$total && empty($data['party_id'])) throw ValidationException::withMessages(['party_id'=>'Select a customer for an unpaid balance.']);
            $number=$this->number($sale?'INV':'PUR');
            if (!empty($data['request_key'])) {
                $existing=DB::table('documents')->where('request_key',$data['request_key'])->lockForUpdate()->first();
                if ($existing) return (int)$existing->id;
            }
            $doc=DB::table('documents')->insertGetId(['request_key'=>$data['request_key']??null,'number'=>$number,'kind'=>$kind,'document_date'=>$date,'party_id'=>$data['party_id']??null,'subtotal'=>$this->money($subtotal),'discount'=>$discount,'vat'=>$vat,'vat_rate'=>$sale?($data['vat_rate']??0):0,'total'=>$total,'paid'=>$paid,'reference'=>$data['reference']??null,'table_name'=>$data['table_name']??null,'waiter'=>$data['waiter']??null,'remarks'=>$data['remarks']??null,'user_id'=>$user,'created_at'=>now(),'updated_at'=>now()]);
            foreach ($lines as $line) {
                $id=$line['id']; $qty=$line['qty']; $price=$line['price']; $product=$line['product'];
                DB::table('document_lines')->insert(['document_id'=>$doc,'product_id'=>$id,'quantity'=>$qty,'price'=>$price,'total'=>$line['total'],'created_at'=>now(),'updated_at'=>now()]);
                if ($sale && !$entertain && $product->producible) {
                    $recipe=DB::table('recipes')->where('product_id',$id)->get();
                    if ($recipe->isEmpty()) throw ValidationException::withMessages(['lines'=>"Missing recipe for product $id."]);
                    foreach ($recipe as $ingredient) {
                        $ingredientId=(int)$ingredient->ingredient_id;
                        DB::table('products')->where('id',$ingredientId)->lockForUpdate()->first();
                        $consume=round($qty*(float)$ingredient->quantity,3);
                        if ($this->balance($ingredientId,$data['location_id']??null)<$consume) throw ValidationException::withMessages(['lines'=>"Insufficient ingredient stock for product $ingredientId."]);
                        $this->movement($ingredientId,-$consume,'ProductionOut',$date,$doc,0,$data['location_id']??null);
                    }
                    $this->movement($id,$qty,'ProductionIn',$date,$doc,(float)$product->purchase_price,$data['location_id']??null);
                }
                if (!$entertain) $this->movement($id,$sale?-$qty:$qty,$sale?'Out':'In',$date,$doc,$sale?(float)$product->purchase_price:$price,$data['location_id']??null);
            }
            if (!$entertain && !empty($data['party_id'])) {
                $partyType=$sale?'customer':'supplier';
                $this->ledger($partyType,(int)$data['party_id'],$doc,$date,0,$total,'Invoice');
                if ($paid>0) $this->ledger($partyType,(int)$data['party_id'],$doc,$date,$paid,0,'Payment');
            }
            if ($sale && !empty($data['kitchen'])) {
                $kn=$this->number('KOT');
                foreach ($lines as $index=>$l) DB::table('kitchen_orders')->insert(['number'=>$kn.'-'.($index+1),'document_id'=>$doc,'product_id'=>$l['id'],'quantity'=>$l['qty'],'table_name'=>$data['table_name']??null,'status'=>'Pending','created_at'=>now(),'updated_at'=>now()]);
            }
            return $doc;
        },3);
    }
    private function ledger(string $type,int $party,?int $doc,string $date,float $debit,float $credit,string $payment): void {
        DB::table('ledger_entries')->insert(['party_type'=>$type,'party_id'=>$party,'document_id'=>$doc,'entry_date'=>$date,'debit'=>$debit,'credit'=>$credit,'payment_type'=>$payment,'created_at'=>now(),'updated_at'=>now()]);
    }
    public function payment(string $type,int $party,array $data): void {
        DB::transaction(function() use($type,$party,$data) {
            DB::table($type==='customer'?'customers':'suppliers')->where('id',$party)->lockForUpdate()->first();
            $amount=(float)$data['amount'];
            DB::table('ledger_entries')->insert([
                'party_type'=>$type,'party_id'=>$party,'document_id'=>null,'entry_date'=>$data['date'],
                'debit'=>$amount,'credit'=>0,'payment_type'=>$data['payment_type'],
                'remarks'=>$data['remarks']??null,
                'payment_details'=>json_encode(array_intersect_key($data,array_flip(['reference','bank_name','cheque_date']))),
                'created_at'=>now(),'updated_at'=>now()
            ]);
        });
    }
    public function adjust(array $data): void {
        DB::transaction(function() use($data) {
            DB::table('products')->where('id',$data['product_id'])->lockForUpdate()->first();
            $qty=(float)$data['quantity']; $out=$data['type']==='Damage';
            if ($out && $this->balance($data['product_id'],$data['location_id']??null)<$qty) throw ValidationException::withMessages(['quantity'=>'Insufficient stock.']);
            $this->movement($data['product_id'],$out?-$qty:$qty,$data['type'],$data['date'],null,(float)($data['cost']??0),$data['location_id']??null);
        });
    }
    public function produce(array $data): void {
        DB::transaction(function() use($data) {
            $id=(int)$data['product_id']; $qty=(float)$data['quantity'];
            DB::table('products')->where('id',$id)->lockForUpdate()->first();
            $recipe=DB::table('recipes')->where('product_id',$id)->get();
            if ($recipe->isEmpty()) throw ValidationException::withMessages(['product_id'=>'Recipe required.']);
            foreach ($recipe as $r) {
                DB::table('products')->where('id',$r->ingredient_id)->lockForUpdate()->first();
                $used=round($qty*(float)$r->quantity,3);
                if ($this->balance($r->ingredient_id,$data['location_id']??null)<$used) throw ValidationException::withMessages(['quantity'=>'Insufficient ingredient stock.']);
                $this->movement($r->ingredient_id,-$used,'ProductionOut',$data['date'],null,0,$data['location_id']??null);
            }
            $this->movement($id,$qty,'ProductionIn',$data['date'],null,0,$data['location_id']??null);
        },3);
    }
    public function returnPurchase(int $original,array $data,int $user): int {
        return DB::transaction(function() use($original,$data,$user) {
            $doc=DB::table('documents')->where('id',$original)->where('kind','purchase')->lockForUpdate()->first();
            if(!$doc || !$doc->party_id) throw ValidationException::withMessages(['purchase'=>'A purchase with a supplier is required.']);
            $existing=DB::table('documents')->where('request_key',$data['request_key'])->first();
            if($existing) return (int)$existing->id;
            if($data['date']<$doc->document_date) throw ValidationException::withMessages(['date'=>'Return date precedes the purchase.']);
            $lines=[]; $subtotal=0; $total=0; $quantities=[];
            foreach($data['lines'] as $line) {
                $qty=(float)($line['quantity']??0); if($qty<=0) continue;
                $source=DB::table('document_lines')->where('id',$line['source_line_id'])->where('document_id',$original)->first();
                if(!$source || isset($quantities[$source->id])) throw ValidationException::withMessages(['lines'=>'Invalid or repeated purchase line.']);
                $quantities[$source->id]=true;
                $returned=DB::table('document_lines as l')->join('documents as d','d.id','=','l.document_id')
                    ->where('d.parent_document_id',$original)->where('d.kind','purchase_return')->where('l.source_line_id',$source->id)->sum('l.quantity');
                if($qty>(float)$source->quantity-(float)$returned+0.00001)
                    throw ValidationException::withMessages(['lines'=>'Return exceeds the remaining purchased quantity.']);
                $gross=$this->money($qty*(float)$source->price);
                $ratio=(float)$doc->subtotal>0?(float)$doc->total/(float)$doc->subtotal:1;
                $net=$this->money($gross*$ratio); $subtotal+=$gross; $total+=$net;
                $lines[]=compact('source','qty','gross','net');
            }
            if(!$lines) throw ValidationException::withMessages(['lines'=>'Enter at least one return quantity.']);
            $needed=[];
            foreach($lines as $l) $needed[$l['source']->product_id]=($needed[$l['source']->product_id]??0)+$l['qty'];
            ksort($needed);
            foreach($needed as $product=>$qty) {
                DB::table('products')->where('id',$product)->lockForUpdate()->first();
                if($this->balance($product,$data['location_id']??null)+0.00001<$qty)
                    throw ValidationException::withMessages(['lines'=>'Insufficient stock for a return.']);
            }
            $id=DB::table('documents')->insertGetId(['number'=>$this->number('PRT'),'kind'=>'purchase_return',
                'parent_document_id'=>$original,'request_key'=>$data['request_key'],'document_date'=>$data['date'],
                'party_id'=>$doc->party_id,'subtotal'=>$this->money($subtotal),'discount'=>$this->money($subtotal-$total),
                'vat'=>0,'vat_rate'=>0,'total'=>$this->money($total),'paid'=>0,'remarks'=>$data['remarks']??null,
                'user_id'=>$user,'created_at'=>now(),'updated_at'=>now()]);
            foreach($lines as $l) {
                $s=$l['source'];
                DB::table('document_lines')->insert(['document_id'=>$id,'source_line_id'=>$s->id,'product_id'=>$s->product_id,
                    'quantity'=>$l['qty'],'price'=>$s->price,'total'=>$l['net'],'created_at'=>now(),'updated_at'=>now()]);
                $this->movement($s->product_id,-$l['qty'],'PurchaseReturn',$data['date'],$id,(float)$s->price,$data['location_id']??null);
            }
            $this->ledger('supplier',(int)$doc->party_id,$id,$data['date'],$this->money($total),0,'PurchaseReturn');
            return $id;
        },3);
    }
}
