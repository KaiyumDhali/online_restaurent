<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use RuntimeException;
class LegacyImporter {
    private array $maps=[];
    private array $issues=[];
    private array $data=[];
    private function issue(string $table,$id,string $reason): void {
        $this->issues[]=['source_table'=>$table,'source_id'=>(string)$id,'reason'=>$reason,'created_at'=>now(),'updated_at'=>now()];
    }
    private function mapped(string $table,$id): ?int {
        if($id===null || $id==='') return null;
        return $this->maps[$table][(string)$id]??null;
    }
    private function remember(string $table,$old,string $module,int $id): void {
        $this->maps[$table][(string)$old]=$id;
        DB::table('legacy_id_maps')->insert(['module'=>$module,'legacy_id'=>(string)$old,'record_id'=>$id]);
    }
    private function rows(string $table): array { return $this->data[$table]??[]; }
    private function date($v): ?string {
        if(!$v || !preg_match('/^\d{4}-\d{2}-\d{2}/',(string)$v)) return null;
        return substr($v,0,10);
    }
    public function load(string $dir): void {
        $manifest=json_decode(file_get_contents($dir.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
        foreach($manifest as $table=>$info) {
            if(!preg_match('/^\w+$/',$table) || in_array($table,['UserDetails','PermissionMap','PermissionList'],true)) throw new RuntimeException('Unexpected source table.');
            $file=$dir.'/'.$table.'.json';
            if(!is_file($file) || !hash_equals(strtolower($info['sha256']),hash_file('sha256',$file))) throw new RuntimeException("Checksum mismatch: $table");
            $rows=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
            if(!is_array($rows) || count($rows)!==(int)$info['count']) throw new RuntimeException("Row count mismatch: $table");
            $this->data[$table]=$rows;
        }
    }
    public function run(): array {
        if(DB::table('legacy_archive')->exists() || DB::table('products')->exists() || DB::table('documents')->exists() || DB::table('stock_movements')->exists())
            throw new RuntimeException('Import requires an empty staging database.');
        foreach($this->data as $table=>$rows) foreach($rows as $n=>$row)
            DB::table('legacy_archive')->insert(['source_table'=>$table,'row_number'=>$n+1,'payload'=>json_encode($row,JSON_THROW_ON_ERROR)]);
        $simple=[
          'Category'=>['categories','CategoryID',['name'=>'CategoryName','sales_category'=>'IsSalesCategory']],
          'Unit'=>['units','UnitID',['name'=>'UnitName']],
          'Brand'=>['brands','BrandID',['name'=>'BrandName']],
          'Customer'=>['customers','CustomerID',['name'=>'CustomerName','phone'=>'CustomerMobile','email'=>'CustomerEmail','address'=>'CustomerAddress']],
          'Supplier'=>['suppliers','SupplierID',['name'=>'SupplierName','phone'=>'SupplierPhone','email'=>'SupplierEmail','address'=>'SupplierAddress']],
          'Department'=>['departments','DepartmentID',['name'=>'DepartmentName']],
          'Designation'=>['designations','DesignationID',['name'=>'DesignationName']],
          'ExpenseTitle'=>['expense_titles','ExpenseTitleID',['name'=>'ExpenseTitleName']],
          'IncomeTitle'=>['income_titles','IncomeTitleID',['name'=>'IncomeTitleName']],
          'EMPLedgerTitle'=>['ledger_titles','EMPLedgerTitleID',['name'=>'EMPLedgerTitleName']],
          'ProductionCostTitle'=>['production_titles','CostTitleID',['name'=>'ProductionCostTitle']],
          'AssetCategory'=>['asset_categories','CategoryID',['name'=>'CategoryName']],
          'BankAccountNumber'=>['banks','BankAccountID',['name'=>'AccountNumber','account_number'=>'AccountNumber']],
          'CompanyInformation'=>['company','CompanyID',['name'=>'CompanyName','address'=>'Address','phone'=>'Phone','email'=>'Email']],
          'SetMenu'=>['food_sets','SetMenuID',['name'=>'SetMenuName']],
          'ReservationSettings'=>['reservation_settings','ReservationSettingsID',['name'=>'ReservationItem']]
        ];
        foreach($simple as $table=>[$module,$key,$fields]) foreach($this->rows($table) as $row) {
            $v=[]; foreach($fields as $to=>$from) $v[$to]=$row[$from]??null;
            if(!isset($v['name']) || trim($v['name'])==='') {$this->issue($table,$row[$key]??'','Missing name');continue;}
            $v['name']=mb_substr($v['name'],0,190);
            if($module==='categories') $v['sales_category']=(int)($v['sales_category']??0);
            if($module==='food_sets') $v['price']=0;
            if($module==='reservation_settings') $v['capacity']=0;
            if($module==='banks') {
                $bank=collect($this->rows('Bank'))->firstWhere('BankID',$row['BankID']??null);
                $v['bank_name']=$bank['BankName']??null;
            }
            $id=DB::table($module)->insertGetId($v+['created_at'=>now(),'updated_at'=>now()]);
            $this->remember($table,$row[$key],$module,$id);
        }
        foreach($this->rows('Product') as $r) {
            $id=DB::table('products')->insertGetId([
              'name'=>mb_substr($r['ProductName']?:'Product '.$r['ProductID'],0,190),'code'=>$r['ProductCode']?:null,
              'category_id'=>$this->mapped('Category',$r['CategoryID']??null),'brand_id'=>$this->mapped('Brand',$r['BrandID']??null),
              'unit_id'=>null,'purchase_price'=>$r['PurchasePrice']??0,'sale_price'=>$r['ProductPrice']??0,
              'minimum_quantity'=>$r['MinimumAlertQuantity']??0,'saleable'=>(int)($r['IsSaleable']??0),
              'purchaseable'=>(int)($r['IsPurchaseable']??0),'producible'=>(int)($r['IsProducible']??0),
              'description'=>$r['ProductDescription']??null,'created_at'=>now(),'updated_at'=>now()
            ]);
            $this->remember('Product',$r['ProductID'],'products',$id);
        }
        foreach($this->rows('Employee') as $r) {
            $department=collect($this->rows('Department'))->firstWhere('DepartmentID',$r['Department']??null);
            $designation=collect($this->rows('Designation'))->firstWhere('DesignationID',$r['Designation']??null);
            $id=DB::table('employees')->insertGetId(['name'=>$r['EmployeeName']?:'Employee '.$r['EmployeeID'],
                'department'=>$department['DepartmentName']??null,'designation'=>$designation['DesignationName']??null,
                'phone'=>$r['EmployeeMobile']??null,'address'=>$r['EmployeeAddress']??null,'created_at'=>now(),'updated_at'=>now()]);
            $this->remember('Employee',$r['EmployeeID'],'employees',$id);
        }
        foreach($this->rows('AssetProduct') as $r) {
            $id=DB::table('assets')->insertGetId(['name'=>$r['ProductName']?:'Asset '.$r['ProductID'],
                'category_id'=>$this->mapped('AssetCategory',$r['CategoryID']??null),'quantity'=>0,'value'=>$r['PurchasePrice']??0,'created_at'=>now(),'updated_at'=>now()]);
            $this->remember('AssetProduct',$r['ProductID'],'assets',$id);
        }
        $production=[]; foreach($this->rows('Production') as $r) $production[$r['ProductionID']]=$r['ProductID'];
        foreach($this->rows('BillOfMaterials') as $r) {
            $p=$this->mapped('Product',$production[$r['ProductionID']]??null); $i=$this->mapped('Product',$r['ProductID']??null);
            if(!$p || !$i) {$this->issue('BillOfMaterials',$r['BomID'],'Missing product mapping');continue;}
            $id=DB::table('recipes')->insertGetId(['name'=>'Legacy BOM '.$r['BomID'],'product_id'=>$p,'ingredient_id'=>$i,
                'quantity'=>$r['Quantity']??0,'created_at'=>now(),'updated_at'=>now()]);
            $this->remember('BillOfMaterials',$r['BomID'],'recipes',$id);
        }
        foreach($this->rows('SetMenuDetails') as $r) {
            $set=$this->mapped('SetMenu',$r['SetMenuID']); $p=$this->mapped('Product',$r['ProductID']);
            if(!$set || !$p) {$this->issue('SetMenuDetails',$r['SetMenuDetailsID'],'Missing set or product');continue;}
            $id=DB::table('food_set_items')->insertGetId(['name'=>'Legacy item '.$r['SetMenuDetailsID'],'set_id'=>$set,'product_id'=>$p,'quantity'=>1,'created_at'=>now(),'updated_at'=>now()]);
            $this->remember('SetMenuDetails',$r['SetMenuDetailsID'],'food_set_items',$id);
        }
        $links=[];
        foreach(['Sales','Purchase'] as $table) foreach($this->rows($table) as $r) {
            $sale=$table==='Sales'; $old=$r[$sale?'SalesID':'PurchaseID']; $num=$r[$sale?'SalesNo':'PurchaseNo']??'';
            $date=$this->date($r[$sale?'SalesDate':'PurchaseDate']??null);
            if(!$date) {$this->issue($table,$old,'Missing document date');continue;}
            $party=$this->mapped($sale?'Customer':'Supplier',$r[$sale?'CustomerID':'SupplierID']??null);
            $kind=$sale?(($r['SalesType']??'')==='Entertain'?'entertainment':'sale'):'purchase';
            $id=DB::table('documents')->insertGetId(['number'=>'LEG-'.($sale?'S':'P').'-'.$old,'kind'=>$kind,
              'document_date'=>$date,'party_id'=>$party,'subtotal'=>$r[$sale?'TotalAmount':'PurchaseTotal']??0,
              'discount'=>$r[$sale?'Discount':'PurchaseDiscount']??0,'vat'=>$sale?($r['VATTotal']??0):0,
              'total'=>$r[$sale?'NetPayable':'PurchaseNetTotal']??0,'paid'=>min((float)($r[$sale?'ReceivedAmount':'GivenAmount']??0),(float)($r[$sale?'NetPayable':'PurchaseNetTotal']??0)),
              'reference'=>$num,'table_name'=>$r['TableName']??null,'waiter'=>$r['WaiterName']??null,
              'remarks'=>$r['Remarks']??null,'created_at'=>now(),'updated_at'=>now()]);
            $this->remember($table,$old,$sale?'legacy_sales':'legacy_purchases',$id);
            if($num!=='') $links[$kind][(string)$num][]=$id;
            if(!$party) $this->issue($table,$old,'Party mapping missing');
        }
        foreach($this->rows('Stock') as $r) {
            $p=$this->mapped('Product',$r['ProductID']??null); $date=$this->date($r['StockDate']??null);
            if(!$p) {$this->issue('Stock',$r['StockID'],'Missing product; archive retained');continue;}
            if(!$date) $this->issue('Stock',$r['StockID'],'Undated movement retained in stock balance');
            $type=$r['StockType']??'Legacy'; $qty=(float)($r['StockInQuantity']??0)-(float)($r['StockOutQuantity']??0);
            $kind=$type==='Out'?'sale':($type==='In'?'purchase':null); $num=(string)($r['InvoiceNo']??'');
            $matches=$kind?($links[$kind][$num]??[]):[]; $doc=count($matches)===1?$matches[0]:null;
            if($kind && !$doc) $this->issue('Stock',$r['StockID'],count($matches)>1?'Ambiguous duplicate invoice; no document link':'No matching document; no document link');
            $id=DB::table('stock_movements')->insertGetId(['product_id'=>$p,'document_id'=>$doc,'type'=>$type,
              'movement_date'=>$date,'quantity'=>$qty,'unit_cost'=>($qty>=0?($r['StockInPerUnitPrice']??0):($r['PurchasePrice']??0)),
              'remarks'=>'Legacy stock '.$r['StockID'].' / invoice '.$num,'created_at'=>now(),'updated_at'=>now()]);
            $this->remember('Stock',$r['StockID'],'legacy_stock',$id);
            if($doc && $qty!=0) DB::table('document_lines')->insert(['document_id'=>$doc,'product_id'=>$p,'quantity'=>abs($qty),
              'price'=>$qty<0?($r['StockOutPerUnitPrice']??0):($r['StockInPerUnitPrice']??0),
              'total'=>$qty<0?($r['StockOutTotalAmount']??0):($r['StockInTotalAmount']??0),'created_at'=>now(),'updated_at'=>now()]);
        }
        foreach(['CustomerLedger'=>'Customer','SupplierLedger'=>'Supplier'] as $table=>$partyType) foreach($this->rows($table) as $r) {
            $key=$table.'ID'; $party=$this->mapped($partyType,$r[$partyType.'ID']??null); $date=$this->date($r[$table.'Date']??null);
            if(!$party || !$date) {$this->issue($table,$r[$key],'Missing party or date; archive retained');continue;}
            $id=DB::table('ledger_entries')->insertGetId(['party_type'=>strtolower($partyType),'party_id'=>$party,
                'entry_date'=>$date,'debit'=>$r['Debit']??0,'credit'=>$r['Credit']??0,'payment_type'=>$r['PaymentType']??'Legacy',
                'remarks'=>trim(($r['Remarks']??'').' / legacy invoice '.($r['InvoiceNo']??'')),
                'created_at'=>now(),'updated_at'=>now()]);
            $this->remember($table,$r[$key],'legacy_'.strtolower($table),$id);
        }
        foreach(['Income','Expense'] as $table) foreach($this->rows($table) as $r) {
            $date=$this->date($r[$table.'Date']??null); if(!$date){$this->issue($table,$r[$table.'ID'],'Missing date');continue;}
            $title=$this->mapped($table.'Title',$r[$table.'TitleID']??null);
            $id=DB::table('finance_entries')->insertGetId(['type'=>$table,'entry_date'=>$date,'title_id'=>$title,
                'amount'=>$r['Amount']??0,'remarks'=>$r['Description']??$r['Remarks']??null,'created_at'=>now(),'updated_at'=>now()]);
            $this->remember($table,$r[$table.'ID'],'legacy_'.strtolower($table),$id);
        }
        foreach($this->rows('EmployeeLedger') as $r) {
            $employee=$this->mapped('Employee',$r['EmployeeID']); $date=$this->date($r['EmployeeLedgerDate']??null);
            if(!$employee || !$date) {$this->issue('EmployeeLedger',$r['EmployeeLedgerID'],'Missing employee or date');continue;}
            $id=DB::table('employee_entries')->insertGetId(['employee_id'=>$employee,'entry_date'=>$date,'type'=>'Legacy',
              'debit'=>$r['Debit']??0,'credit'=>$r['Credit']??0,'remarks'=>$r['Remarks']??null,'created_at'=>now(),'updated_at'=>now()]);
            $this->remember('EmployeeLedger',$r['EmployeeLedgerID'],'legacy_employee_ledger',$id);
        }
        foreach($this->rows('Reservation') as $r) {
            $settings=collect($this->rows('ReservationSettings'))->firstWhere('ReservationSettingsID',$r['ReservationSettingsID']??null);
            $date=$r['StartTime']??null;
            if(!$this->date($date)) {$this->issue('Reservation',$r['ReservationID'],'Missing start time');continue;}
            $id=DB::table('reservations')->insertGetId([
                'name'=>$r['ReservationNo']?:'Legacy reservation '.$r['ReservationID'],
                'customer_id'=>$this->mapped('Customer',$r['CustomerID']??null),
                'table_name'=>$settings['ReservationItem']??'Unspecified',
                'reserved_at'=>substr($date,0,19),'guests'=>$r['ReservationQuantity']??0,
                'status'=>'Legacy '.($r['Status']??''),'created_at'=>now(),'updated_at'=>now()
            ]);
            $this->remember('Reservation',$r['ReservationID'],'legacy_reservations',$id);
        }
        foreach($this->rows('KitchenOrder') as $r) {
            $product=$this->mapped('Product',$r['ProductID']??null);
            if(!$product) {$this->issue('KitchenOrder',$r['KitchenOrderID'],'Missing product');continue;}
            $matches=$links['sale'][(string)($r['InvoiceNo']??'')]??[];
            DB::table('kitchen_orders')->insert([
                'number'=>'LEG-K-'.$r['KitchenOrderID'],'document_id'=>count($matches)===1?$matches[0]:null,
                'product_id'=>$product,'quantity'=>$r['OrderQuantity']??0,'table_name'=>$r['TableName']??null,
                'status'=>!empty($r['IsOrderReceive'])?'Completed':'Pending','created_at'=>now(),'updated_at'=>now()
            ]);
        }
        foreach($this->rows('BankReconciliation') as $r) {
            $bank=$this->mapped('BankAccountNumber',$r['AccountNumberID']??null);
            $date=$this->date($r['BankReconciliationDate']??null);
            if(!$bank || !$date) {$this->issue('BankReconciliation',$r['BankReconciliationID'],'Missing bank account or date');continue;}
            foreach(['Deposit','Withdraw'] as $type) if((float)($r[$type]??0)!=0) {
                DB::table('finance_entries')->insert(['type'=>$type,'entry_date'=>$date,'bank_id'=>$bank,
                    'amount'=>$r[$type],'remarks'=>trim(($r['Remarks']??'').' / '.($r['Refference']??'')),
                    'created_at'=>now(),'updated_at'=>now()]);
            }
        }
        foreach($this->rows('ProductionCost') as $r) {
            $date=$this->date($r['Date']??null);
            if(!$date) {$this->issue('ProductionCost',$r['ProductionCostID'],'Missing date');continue;}
            DB::table('finance_entries')->insert(['type'=>'ProductionCost','entry_date'=>$date,
                'title_id'=>$this->mapped('ProductionCostTitle',$r['CostTitleID']??null),
                'amount'=>$r['CostAmount']??0,'remarks'=>$r['BatchNo']??null,'created_at'=>now(),'updated_at'=>now()]);
        }
        foreach($this->rows('AssetStock') as $r) {
            $asset=$this->mapped('AssetProduct',$r['ProductID']??null);
            $date=$this->date($r['StockDate']??null);
            if(!$asset || !$date) {$this->issue('AssetStock',$r['StockID'],'Missing asset or date');continue;}
            $in=(float)($r['StockInQuantity']??0); $out=(float)($r['StockOutQuantity']??0);
            $qty=$in-$out;
            DB::table('asset_entries')->insert(['asset_id'=>$asset,'entry_date'=>$date,
                'type'=>$qty>=0?'Purchase':'Disposal','quantity'=>abs($qty),
                'amount'=>$qty>=0?($r['StockInTotalAmount']??0):($r['StockOutTotalAmount']??0),
                'remarks'=>'Legacy asset stock '.$r['StockID'],'created_at'=>now(),'updated_at'=>now()]);
            DB::table('assets')->where('id',$asset)->increment('quantity',$qty);
        }
        foreach($this->issues as $issue) DB::table('legacy_import_issues')->insert($issue);
        $summary=['tables'=>count($this->data),'archive_rows'=>array_sum(array_map('count',$this->data)),
          'issues'=>count($this->issues)];
        foreach(collect($this->issues)->countBy('reason') as $reason=>$count) $summary[$reason]=$count;
        return $summary;
    }
}
