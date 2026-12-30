<?php
namespace App\Http\Controllers;
use App\Services\RestaurantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class RestaurantController extends Controller {
    private function definition(string $module): array {
        $d=config('modules.'.$module); abort_unless(is_array($d),404); return $d;
    }
    private function rules(array $d): array {
        $rules=[];
        foreach(array_slice($d,1) as $field) {
            [$name,$type]=explode(':',rtrim($field,'?'),2);
            $rule=[str_ends_with($field,'?')?'nullable':'required'];
            if(str_starts_with($type,'ref(')) {
                $table=substr($type,4,-1); $rule[]='integer'; $rule[]='exists:'.$table.',id';
            } else $rule[]=match($type){'m','q'=>'numeric|min:0','b'=>'boolean','dt'=>'date','text'=>'string|max:4000',default=>'string|max:190'};
            $rules[$name]=explode('|',implode('|',$rule));
        }
        return $rules;
    }
    public function home() {
        $sales=fn()=>DB::table('documents')->where('kind','sale')->whereDate('document_date',today());
        return view('home',[
            'stats'=>['Sales today'=>$sales()->sum('total'),'Received today'=>$sales()->sum('paid'),
                'Unpaid today'=>max(0,$sales()->sum('total')-$sales()->sum('paid')),
                'Purchases today'=>DB::table('documents')->where('kind','purchase')->whereDate('document_date',today())->sum('total')],
            'pending'=>DB::table('kitchen_orders')->where('status','!=','Completed')->count(),
            'low'=>DB::table('products as p')->leftJoin('stock_movements as m','m.product_id','=','p.id')
                ->where('p.active',1)->where('p.minimum_quantity','>',0)->groupBy('p.id','p.name','p.minimum_quantity')
                ->select('p.name','p.minimum_quantity')->selectRaw('COALESCE(SUM(m.quantity),0) as balance')
                ->havingRaw('COALESCE(SUM(m.quantity),0) <= p.minimum_quantity')->limit(8)->get(),
            'top'=>DB::table('document_lines as l')->join('documents as d','d.id','=','l.document_id')->join('products as p','p.id','=','l.product_id')
                ->where('d.kind','sale')->whereDate('d.document_date',today())->groupBy('p.id','p.name')
                ->select('p.name')->selectRaw('SUM(l.quantity) as qty')->orderByDesc('qty')->limit(5)->get(),
            'bookings'=>DB::table('reservations')->whereDate('reserved_at',today())->orderBy('reserved_at')->limit(8)->get(),
        ]);
    }
    public function tables() {
        return view('floor',[
            'tables'=>DB::table('dining_tables')->where('active',1)->orderBy('name')->get(),
            'busy'=>DB::table('kitchen_orders')->where('status','!=','Completed')->whereNotNull('table_name')->pluck('table_name')->all(),
            'booked'=>DB::table('reservations')->whereDate('reserved_at',today())->pluck('table_name')->all(),
        ]);
    }
    public function index(string $module) {
        $d=$this->definition($module);
        return view('records',['module'=>$module,'definition'=>$d,'rows'=>DB::table($module)->orderByDesc('id')->paginate(25)]);
    }
    public function form(string $module,?int $id=null) {
        $d=$this->definition($module); $row=$id?DB::table($module)->where('id',$id)->first():null;
        if($id) abort_unless($row,404);
        $options=[];
        foreach(array_slice($d,1) as $field) {
            [$name,$type]=explode(':',rtrim($field,'?'),2);
            if(str_starts_with($type,'ref(')) $options[$name]=DB::table(substr($type,4,-1))->orderBy('name')->pluck('name','id');
        }
        return view('record-form',compact('module','d','row','options'));
    }
    public function save(Request $request,string $module,?int $id=null) {
        $d=$this->definition($module); $data=$request->validate($this->rules($d));
        if($module==='products' && $request->hasFile('image')) {
            $request->validate(['image'=>'image|max:5120']);
            $data['image_path']=$request->file('image')->store('products','local');
        }
        if($module==='company' && $request->hasFile('logo')) {
            $request->validate(['logo'=>'image|max:5120']);
            $data['logo_path']=$request->file('logo')->store('company','local');
        }
        foreach(array_slice($d,1) as $field) {
            [$name,$type]=explode(':',rtrim($field,'?'),2);
            if($type==='b') $data[$name]=$request->boolean($name);
        }
        if($id) { abort_unless(DB::table($module)->where('id',$id)->exists(),404); DB::table($module)->where('id',$id)->update($data+['updated_at'=>now()]); }
        else DB::table($module)->insert($data+['created_at'=>now(),'updated_at'=>now()]);
        return redirect()->route('records',$module)->with('message','Record saved.');
    }
    public function productImage(int $id) {
        $path=DB::table('products')->where('id',$id)->value('image_path');
        $disk=\Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($path && $disk->exists($path),404);
        $file=$disk->path($path); $info=@getimagesize($file);
        abort_unless($info && isset($info['mime']),404);
        return response()->file($file,['Content-Type'=>$info['mime']]);
    }
    public function companyLogo(int $id) {
        $path=DB::table('company')->where('id',$id)->value('logo_path');
        $disk=\Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($path && $disk->exists($path),404);
        $file=$disk->path($path); $info=@getimagesize($file);
        abort_unless($info && isset($info['mime']),404);
        return response()->file($file,['Content-Type'=>$info['mime']]);
    }
    public function legacyIssues(Request $r) {
        $query=DB::table('legacy_import_issues');
        if($r->filled('source')) $query->where('source_table',$r->query('source'));
        return view('legacy-issues',['rows'=>$query->orderBy('source_table')->orderBy('id')->paginate(50)->withQueryString(),
            'sources'=>DB::table('legacy_import_issues')->distinct()->orderBy('source_table')->pluck('source_table')]);
    }
    public function reviewIssue(Request $r,int $id) {
        $d=$r->validate(['review_note'=>'required|string|max:4000']);
        abort_unless(DB::table('legacy_import_issues')->where('id',$id)->exists(),404);
        DB::table('legacy_import_issues')->where('id',$id)->update([
            'review_note'=>$d['review_note'],'updated_at'=>now()
        ]);
        return redirect()->route('legacy.issues')->with('message','Review note saved.');
    }
    public function issueDetail(int $id,\App\Services\LegacyResolution $resolver) {
        $issue=DB::table('legacy_import_issues')->where('id',$id)->first();
        abort_unless($issue,404);
        $row=$resolver->source($issue);
        $targets=collect(); $label='';
        if($issue->source_table==='Stock') {
            $kind=match($row['StockType']??'') {'Out'=>'sale','In'=>'purchase',default=>null};
            if($kind) $targets=DB::table('documents')->where('kind',$kind)->where('number','like','LEG-%')
                ->orderBy('document_date')->get(['id','number','reference','document_date','total']);
            $label='Historical document';
        } elseif(in_array($issue->source_table,['CustomerLedger','SupplierLedger','Sales','Purchase'],true)) {
            $customer=in_array($issue->source_table,['CustomerLedger','Sales'],true);
            $targets=DB::table($customer?'customers':'suppliers')->orderBy('name')->get(['id','name']);
            $label=$customer?'Customer':'Supplier';
        }
        $details=array_intersect_key($row,array_flip(['StockID','StockType','StockDate','InvoiceNo','ProductID',
            'StockInQuantity','StockOutQuantity','SalesID','SalesNo','PurchaseID','PurchaseNo','CustomerID',
            'SupplierID','CustomerLedgerID','SupplierLedgerID','CustomerLedgerDate','SupplierLedgerDate','Debit','Credit']));
        return view('issue-detail',compact('issue','details','targets','label'));
    }
    public function resolveIssue(Request $r,int $id,\App\Services\LegacyResolution $resolver) {
        $d=$r->validate(['target'=>'required|integer','date'=>'nullable|date','note'=>'required|string|max:4000']);
        $resolver->resolve($id,$d['target'],$d['date']??null,$d['note']);
        return redirect()->route('legacy.issues')->with('message','Historical posting linked and review recorded.');
    }
    public function legacyArchive(Request $r) {
        $sources=DB::table('legacy_archive')->distinct()->orderBy('source_table')->pluck('source_table');
        $source=$r->query('source',$sources->contains('Sales')?'Sales':($sources->first()??''));
        abort_unless($sources->isEmpty() || $sources->contains($source),404);
        $rows=DB::table('legacy_archive')->where('source_table',$source)->orderBy('row_number')->paginate(20)->withQueryString();
        foreach($rows as $row) {
            $data=json_decode($row->payload,true)??[];
            foreach($data as $key=>&$value) {
                if(preg_match('/cardno|password|accountnumber|bkash.*number/i',$key)) $value='[recorded in archive]';
                elseif(is_string($value) && strlen($value)>500) $value='[long value or image in archive]';
            }
            unset($value);
            $row->fields=$data; unset($row->payload);
        }
        return view('legacy-archive',compact('sources','source','rows'));
    }
    public function documentForm(string $kind) {
        abort_unless(in_array($kind,['sale','purchase','entertainment']),404);
        $products=DB::table('products')->where('active',1)->where($kind==='purchase'?'purchaseable':'saleable',1)->orderBy('name')->get();
        return view('document-form',['kind'=>$kind,'products'=>$products,
            'categories'=>DB::table('categories')->orderBy('name')->pluck('name','id'),
            'locations'=>DB::table('locations')->orderBy('name')->pluck('name','id'),
            'tables'=>DB::table('dining_tables')->where('active',1)->orderBy('name')->pluck('name'),
            'parties'=>DB::table($kind!=='purchase'?'customers':'suppliers')->orderBy('name')->pluck('name','id')]);
    }
    public function documentSave(Request $r,string $kind,RestaurantService $service) {
        abort_unless(in_array($kind,['sale','purchase','entertainment']),404);
        $party=$kind!=='purchase'?'customers':'suppliers';
        $data=$r->validate(['request_key'=>'required|uuid','date'=>'required|date','party_id'=>(in_array($kind,['purchase','entertainment'])?'required':'nullable').'|integer|exists:'.$party.',id',
            'lines'=>'required|array|min:1|max:200','lines.*.product_id'=>'required|integer|exists:products,id',
            'lines.*.quantity'=>'required|numeric|gt:0|max:1000000','lines.*.price'=>'nullable|numeric|min:0|max:10000000',
            'discount'=>'nullable|numeric|min:0','vat_rate'=>'nullable|numeric|min:0|max:100','paid'=>'nullable|numeric|min:0',
            'location_id'=>'nullable|integer|exists:locations,id',
            'reference'=>'nullable|string|max:255','table_name'=>'nullable|string|max:255','waiter'=>'nullable|string|max:255',
            'remarks'=>'nullable|string|max:4000','kitchen'=>'nullable|boolean']);
        $id=$service->document($kind,$data,$r->user()->id);
        return redirect()->route('document.show',$id)->with('message','Document saved.');
    }
    public function documents(string $kind) {
        abort_unless(in_array($kind,['sale','purchase','entertainment','purchase_return']),404);
        return view('documents',['kind'=>$kind,'rows'=>DB::table('documents')->where('kind',$kind)->orderByDesc('id')->paginate(25)]);
    }
    public function purchaseReturnForm(int $id) {
        $doc=DB::table('documents')->where('id',$id)->where('kind','purchase')->first(); abort_unless($doc,404);
        $lines=DB::table('document_lines as l')->join('products as p','p.id','=','l.product_id')
            ->where('l.document_id',$id)->select('l.*','p.name')->get();
        foreach($lines as $line) {
            $line->returned=DB::table('document_lines as l')->join('documents as d','d.id','=','l.document_id')
                ->where('d.parent_document_id',$id)->where('d.kind','purchase_return')->where('l.source_line_id',$line->id)->sum('l.quantity');
        }
        return view('purchase-return',compact('doc','lines')+['locations'=>DB::table('locations')->pluck('name','id')]);
    }
    public function purchaseReturnSave(Request $r,int $id,RestaurantService $service) {
        $d=$r->validate(['request_key'=>'required|uuid','date'=>'required|date_format:Y-m-d',
            'location_id'=>'nullable|integer|exists:locations,id','remarks'=>'nullable|string|max:4000',
            'lines'=>'required|array|min:1','lines.*.source_line_id'=>'required|integer',
            'lines.*.quantity'=>'required|numeric|min:0|max:1000000']);
        $return=$service->returnPurchase($id,$d,$r->user()->id);
        return redirect()->route('document.show',$return)->with('message','Purchase return posted.');
    }
    public function show(int $id) {
        $doc=DB::table('documents')->where('id',$id)->first(); abort_unless($doc,404);
        $lines=DB::table('document_lines')->join('products','products.id','=','document_lines.product_id')->where('document_id',$id)->select('document_lines.*','products.name')->get();
        $company=DB::table('company')->orderBy('id')->first();
        $party=$doc->party_id?DB::table(in_array($doc->kind,['purchase','purchase_return'])?'suppliers':'customers')->where('id',$doc->party_id)->first():null;
        return view('document',compact('doc','lines','company','party'));
    }
    public function inventory(Request $r) {
        $location=$r->integer('location')?:null;
        $rows=DB::table('products')->leftJoin('stock_movements',function($join) use($location) {
            $join->on('products.id','=','stock_movements.product_id');
            if($location) $join->where('stock_movements.location_id',$location);
        })->select('products.id','products.name')->selectRaw('COALESCE(SUM(stock_movements.quantity),0) AS balance')->groupBy('products.id','products.name')->orderBy('products.name')->paginate(25)->withQueryString();
        $locations=DB::table('locations')->orderBy('name')->pluck('name','id');
        return view('inventory',compact('rows','locations','location'));
    }
    public function movement() {
        return view('movements',['rows'=>DB::table('stock_movements')->join('products','products.id','=','stock_movements.product_id')->select('stock_movements.*','products.name')->orderByDesc('stock_movements.id')->paginate(25)]);
    }
    public function stockForm(string $action) {
        abort_unless(in_array($action,['adjust','produce']),404);
        return view('stock-form',['action'=>$action,'products'=>DB::table('products')->orderBy('name')->pluck('name','id'),'locations'=>DB::table('locations')->pluck('name','id')]);
    }
    public function stockSave(Request $r,string $action,RestaurantService $service) {
        abort_unless(in_array($action,['adjust','produce']),404);
        $data=$r->validate(['product_id'=>'required|integer|exists:products,id','quantity'=>'required|numeric|gt:0|max:1000000',
            'date'=>'required|date','type'=>'nullable|in:Opening,AdjustmentIn,Damage,ByProductIn',
            'cost'=>'nullable|numeric|min:0','location_id'=>'nullable|integer|exists:locations,id']);
        if($action==='adjust') { abort_if(empty($data['type']),422); $service->adjust($data); }
        else $service->produce($data);
        return redirect()->route('inventory')->with('message','Stock posted.');
    }
    public function ledger(string $type,int $id) {
        abort_unless(in_array($type,['customer','supplier']),404);
        $party=DB::table($type==='customer'?'customers':'suppliers')->where('id',$id)->first(); abort_unless($party,404);
        $query=DB::table('ledger_entries')->where('party_type',$type)->where('party_id',$id);
        $balance=(clone $query)->sum('credit')-(clone $query)->sum('debit');
        $rows=$query->orderByDesc('id')->paginate(25);
        return view('ledger',compact('type','id','party','rows','balance'));
    }
    public function payment(Request $r,string $type,int $id,RestaurantService $service) {
        abort_unless(in_array($type,['customer','supplier']),404);
        abort_unless(DB::table($type==='customer'?'customers':'suppliers')->where('id',$id)->exists(),404);
        $data=$r->validate(['date'=>'required|date','amount'=>'required|numeric|gt:0','payment_type'=>'required|in:Cash,Card,Cheque,bKash,Bank','reference'=>'nullable|string|max:190','bank_name'=>'nullable|string|max:190','cheque_date'=>'nullable|date','remarks'=>'nullable|string|max:4000']);
        $service->payment($type,$id,$data);
        return redirect()->route('ledger',[$type,$id])->with('message','Payment posted.');
    }
    public function finance() {
        return view('finance',['rows'=>DB::table('finance_entries')->orderByDesc('id')->paginate(25),
            'banks'=>DB::table('banks')->pluck('name','id'),'expenses'=>DB::table('expense_titles')->pluck('name','id'),
            'income'=>DB::table('income_titles')->pluck('name','id')]);
    }
    public function financeSave(Request $r) {
        $data=$r->validate(['type'=>'required|in:Income,Expense,Deposit,Withdraw,Reconciliation,AssetPurchase',
          'entry_date'=>'required|date','amount'=>'required|numeric|gt:0','bank_id'=>'nullable|integer|exists:banks,id',
          'title_id'=>'nullable|integer','remarks'=>'nullable|string|max:4000']);
        DB::table('finance_entries')->insert($data+['created_at'=>now(),'updated_at'=>now()]);
        return redirect()->route('finance')->with('message','Entry saved.');
    }
    public function employees() {
        return view('employee-entries',['rows'=>DB::table('employee_entries')->orderByDesc('id')->paginate(25),'employees'=>DB::table('employees')->pluck('name','id')]);
    }
    public function employeeSave(Request $r) {
        $data=$r->validate(['employee_id'=>'required|integer|exists:employees,id','entry_date'=>'required|date','type'=>'required|in:Salary,Bonus,Advance,Payment,Opening','debit'=>'required|numeric|min:0','credit'=>'required|numeric|min:0','remarks'=>'nullable|string|max:4000']);
        DB::table('employee_entries')->insert($data+['created_at'=>now(),'updated_at'=>now()]);
        return redirect()->route('employee.entries')->with('message','Entry saved.');
    }
    public function kitchen() {
        return view('kitchen',['rows'=>DB::table('kitchen_orders')->join('products','products.id','=','kitchen_orders.product_id')->select('kitchen_orders.*','products.name')->where('status','!=','Completed')->orderBy('kitchen_orders.id')->paginate(30)]);
    }
    public function kitchenUpdate(Request $r,int $id) {
        $data=$r->validate(['status'=>'required|in:Pending,Preparing,Ready,Completed']);
        DB::table('kitchen_orders')->where('id',$id)->update($data+['updated_at'=>now()]);
        return redirect()->route('kitchen')->with('message','Order updated.');
    }
    public function reports(Request $r) {
        $kind=$r->query('kind','sale'); abort_unless(in_array($kind,['sale','purchase','purchase_return','entertainment','stock','customer','supplier','finance','employee','product','profit_daily','profit_monthly','bank','production_cost','asset','reservation','kitchen']),404);
        $dates=$r->validate(['from'=>'nullable|date','to'=>'nullable|date|after_or_equal:from']);
        if(in_array($kind,['product','profit_daily','profit_monthly'])) return $this->summaryReport($r,$kind,$dates);
        [$table,$column]=match($kind){
            'sale','purchase','purchase_return','entertainment'=>['documents','document_date'],
            'stock'=>['stock_movements','movement_date'],'customer','supplier'=>['ledger_entries','entry_date'],
            'finance'=>['finance_entries','entry_date'],'bank'=>['bank_book_entries','entry_date'],
            'production_cost'=>['production_cost_entries','entry_date'],'asset'=>['asset_entries','entry_date'],
            'reservation'=>['reservations','reserved_at'],'kitchen'=>['kitchen_orders','created_at'],
            default=>['employee_entries','entry_date']};
        $q=DB::table($table)->select($table.'.*');
        if(in_array($kind,['sale','purchase','purchase_return','entertainment'])) $q->where('kind',$kind);
        if(in_array($kind,['customer','supplier'])) $q->where('party_type',$kind);
        $filter=$r->validate(['entity'=>'nullable|integer|min:1']);
        $entityColumn=match($kind){'stock'=>'product_id','customer','supplier'=>'party_id','bank'=>'bank_id',
            'employee'=>'employee_id','asset'=>'asset_id','production_cost'=>'title_id',default=>null};
        if($entityColumn && !empty($filter['entity'])) $q->where($entityColumn,$filter['entity']);
        if(!empty($dates['from'])) $q->whereDate($column,'>=',$dates['from']);
        if(!empty($dates['to'])) $q->whereDate($column,'<=',$dates['to']);
        $labels=match($kind) {
            'sale','entertainment'=>['party_id'=>['customers','customer_name']],
            'purchase','purchase_return'=>['party_id'=>['suppliers','supplier_name']],
            'stock'=>['product_id'=>['products','product_name'],'location_id'=>['locations','location_name']],
            'customer'=>['party_id'=>['customers','customer_name']],
            'supplier'=>['party_id'=>['suppliers','supplier_name']],
            'employee'=>['employee_id'=>['employees','employee_name']],
            'bank'=>['bank_id'=>['banks','bank_name']],
            'production_cost'=>['title_id'=>['production_titles','title_name']],
            'asset'=>['asset_id'=>['assets','asset_name']],
            'kitchen'=>['product_id'=>['products','product_name']],default=>[]
        };
        $lookups=[];
        foreach($labels as $key=>[$lookupTable,$label]) $lookups[$key]=[$label=>DB::table($lookupTable)->pluck('name','id')];
        $decorate=function($row) use($lookups) {
            foreach($lookups as $key=>$lookup) foreach($lookup as $label=>$names) $row->$label=$names[$row->$key??0]??null;
            return $row;
        };
        if($r->boolean('csv')) {
            $rows=$q->orderBy('id')->get()->map($decorate);
            return response()->streamDownload(function() use($rows){$f=fopen('php://output','w'); if($rows->isNotEmpty()){fputcsv($f,array_keys((array)$rows->first()),',','"',''); foreach($rows as $row) fputcsv($f,array_values((array)$row),',','"','');} fclose($f);},$kind.'.csv',['Content-Type'=>'text/csv']);
        }
        $sumColumns=match($kind){
            'sale','purchase','purchase_return','entertainment'=>['total','paid'],
            'customer','supplier','employee'=>['debit','credit'],'stock'=>['quantity'],
            'bank'=>['deposit','withdraw'],'finance','production_cost','asset'=>['amount'],default=>[]};
        $totals=[];
        foreach($sumColumns as $col) $totals[$col]=(clone $q)->sum($col);
        $rows=$q->orderByDesc($table.'.id')->paginate(25)->withQueryString();
        $rows->getCollection()->transform($decorate);
        $entities=match($kind){
            'stock'=>DB::table('products')->pluck('name','id'),'customer'=>DB::table('customers')->pluck('name','id'),
            'supplier'=>DB::table('suppliers')->pluck('name','id'),'bank'=>DB::table('banks')->pluck('name','id'),
            'employee'=>DB::table('employees')->pluck('name','id'),'asset'=>DB::table('assets')->pluck('name','id'),
            'production_cost'=>DB::table('production_titles')->pluck('name','id'),default=>collect()};
        return view('reports',compact('kind','rows','totals','entities'));
    }
    public function assets() {
        return view('assets-workflow',['rows'=>DB::table('asset_entries')->join('assets','assets.id','=','asset_entries.asset_id')->select('asset_entries.*','assets.name')->orderByDesc('asset_entries.id')->paginate(25),'assets'=>DB::table('assets')->pluck('name','id')]);
    }
    public function assetSave(Request $r) {
        $d=$r->validate(['asset_id'=>'required|integer|exists:assets,id','type'=>'required|in:Purchase,Disposal','entry_date'=>'required|date','quantity'=>'required|numeric|gt:0','amount'=>'required|numeric|min:0','remarks'=>'nullable|string|max:4000']);
        DB::transaction(function() use($d) {
            $asset=DB::table('assets')->where('id',$d['asset_id'])->lockForUpdate()->first();
            $qty=(float)$d['quantity']*($d['type']==='Purchase'?1:-1);
            abort_if((float)$asset->quantity+$qty<0,422,'Insufficient asset quantity.');
            DB::table('assets')->where('id',$asset->id)->update(['quantity'=>(float)$asset->quantity+$qty,'updated_at'=>now()]);
            DB::table('asset_entries')->insert($d+['created_at'=>now(),'updated_at'=>now()]);
        });
        return redirect()->route('asset.entries')->with('message','Asset movement posted.');
    }
    private function summaryReport(Request $r,string $kind,array $dates) {
        $filter=function($q,$column) use($dates) {
            if(!empty($dates['from'])) $q->whereDate($column,'>=',$dates['from']);
            if(!empty($dates['to'])) $q->whereDate($column,'<=',$dates['to']);
            return $q;
        };
        if($kind==='product') {
            $q=DB::table('document_lines as l')->join('documents as d','d.id','=','l.document_id')
                ->join('products as p','p.id','=','l.product_id')->where('d.kind','sale');
            $filter($q,'d.document_date');
            $rows=$q->select('p.id','p.name')->selectRaw('SUM(l.quantity) AS quantity, SUM(l.total) AS revenue')
                ->groupBy('p.id','p.name')->orderBy('p.name')->get();
        } else {
            $period=fn($date)=>substr((string)$date,0,$kind==='profit_monthly'?7:10);
            $data=[];
            $add=function($date,$key,$amount) use(&$data,$period) {
                $p=$period($date);
                if(!isset($data[$p])) $data[$p]=['period'=>$p,'sales'=>0,'cost'=>0,'income'=>0,'expense'=>0];
                $data[$p][$key]+=(float)$amount;
            };
            foreach($filter(DB::table('documents')->where('kind','sale'),'document_date')->select('document_date','total','vat')->get() as $d)
                $add($d->document_date,'sales',$d->total-$d->vat);
            foreach($filter(DB::table('stock_movements')->where('type','Out'),'movement_date')->get() as $m)
                $add($m->movement_date,'cost',-(float)$m->quantity*(float)$m->unit_cost);
            foreach($filter(DB::table('finance_entries')->whereIn('type',['Income','Expense']),'entry_date')->get() as $f)
                $add($f->entry_date,strtolower($f->type),$f->amount);
            krsort($data); $rows=collect(array_values($data))->map(function($v) {
                $v['estimated_profit']=round($v['sales']-$v['cost']+$v['income']-$v['expense'],2);
                return (object)$v;
            });
        }
        if($r->boolean('csv')) return response()->streamDownload(function() use($rows) {
            $f=fopen('php://output','w');
            if($rows->isNotEmpty()) {
                fputcsv($f,array_keys((array)$rows->first()),',','"','');
                foreach($rows as $row) fputcsv($f,array_values((array)$row),',','"','');
            }
            fclose($f);
        },$kind.'.csv',['Content-Type'=>'text/csv']);
        return view('summary-report',compact('rows','kind'));
    }
    public function opening(Request $r,string $type,int $id) {
        abort_unless(in_array($type,['customer','supplier']),404);
        $d=$r->validate(['date'=>'required|date','amount'=>'required|numeric|gt:0','direction'=>'required|in:Debit,Credit','remarks'=>'nullable|string|max:4000']);
        DB::transaction(function() use($type,$id,$d) {
            $party=DB::table($type==='customer'?'customers':'suppliers')->where('id',$id)->lockForUpdate()->first();
            abort_unless($party,404);
            $exists=DB::table('ledger_entries')->where('party_type',$type)->where('party_id',$id)->where('payment_type','Opening')->exists();
            abort_if($exists,422,'An opening balance is already recorded.');
            DB::table('ledger_entries')->insert([
                'party_type'=>$type,'party_id'=>$id,'entry_date'=>$d['date'],'payment_type'=>'Opening',
                'debit'=>$d['direction']==='Debit'?$d['amount']:0,'credit'=>$d['direction']==='Credit'?$d['amount']:0,
                'remarks'=>$d['remarks']??null,'created_at'=>now(),'updated_at'=>now()
            ]);
        });
        return redirect()->route('ledger',[$type,$id])->with('message','Opening balance posted.');
    }
}
