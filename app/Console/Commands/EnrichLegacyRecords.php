<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
class EnrichLegacyRecords extends Command {
    protected $signature='restaurant:legacy-enrich';
    protected $description='Restore mapped desktop fields and product images in the staging database';
    public function handle(): int {
        if(DB::connection()->getDatabaseName()!=='restaurant_migration') {
            $this->error('Requires restaurant_migration.'); return 1;
        }
        $count=0; $categories=[];
        foreach(DB::table('legacy_archive')->where('source_table','Category')->orderBy('id')->cursor() as $entry) {
            $r=json_decode($entry->payload,true,512,JSON_THROW_ON_ERROR);
            $categories[$r['CategoryID']]=$r['IsSalesCategory']??null;
        }
        $assetCategories=DB::table('legacy_id_maps')->where('module','asset_categories')->pluck('record_id','legacy_id');
        $subcategories=DB::table('legacy_id_maps')->where('module','legacy_asset_subcategories')->pluck('record_id','legacy_id');
        foreach(DB::table('legacy_archive')->where('source_table','AssetSubCategory')->orderBy('id')->cursor() as $entry) {
            $r=json_decode($entry->payload,true,512,JSON_THROW_ON_ERROR); $old=$r['SubCategoryID'];
            if(isset($subcategories[$old])) continue;
            $id=DB::table('asset_subcategories')->insertGetId(['name'=>$r['SubCategoryName']?:'Subcategory '.$old,
                'category_id'=>$assetCategories[$r['CategoryID']??0]??null,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('legacy_id_maps')->insert(['module'=>'legacy_asset_subcategories','legacy_id'=>(string)$old,'record_id'=>$id]);
            $subcategories[$old]=$id;
        }
        $suppliers=DB::table('legacy_id_maps')->where('module','suppliers')->pluck('record_id','legacy_id');
        $brands=DB::table('legacy_id_maps')->where('module','brands')->pluck('record_id','legacy_id');
        foreach(['Product'=>'products','Reservation'=>'legacy_reservations','ReservationSettings'=>'reservation_settings','Sales'=>'legacy_sales',
            'AssetProduct'=>'assets','Employee'=>'employees','CompanyInformation'=>'company'] as $source=>$module) {
            $maps=DB::table('legacy_id_maps')->where('module',$module)->pluck('record_id','legacy_id');
            foreach(DB::table('legacy_archive')->where('source_table',$source)->orderBy('id')->cursor() as $entry) {
                $r=json_decode($entry->payload,true,512,JSON_THROW_ON_ERROR);
                $key=match($source){'Product','AssetProduct'=>'ProductID','Reservation'=>'ReservationID',
                    'ReservationSettings'=>'ReservationSettingsID','Employee'=>'EmployeeID','CompanyInformation'=>'CompanyID',default=>'SalesID'};
                $id=$maps[(string)($r[$key]??'')]??null; if(!$id) continue;
                if($source==='Product') {
                    $category=$categories[$r['CategoryID']??0]??null;
                    $values=['taxable'=>(bool)($r['IsTaxable']??false),'kitchen_item'=>(bool)($r['IsKOTProd']??false),'consumable'=>(bool)($r['IsConsumable']??false),
                        'size'=>$r['ProductSize']??null,'color'=>$r['ProductColor']??null,'active'=>(int)($r['Status']??0)===1,
                        'saleable'=>$r['IsSaleable']===null?($category!==null && (int)$category===1):(bool)$r['IsSaleable'],
                        'purchaseable'=>$r['IsPurchaseable']===null?($category!==null && (int)$category===0):(bool)$r['IsPurchaseable']];
                    $image=base64_decode($r['ProductImage']??'',true);
                    if($image && @getimagesizefromstring($image)) {
                        $path='legacy-media/products/'.$id.'.bin';
                        Storage::disk('local')->put($path,$image); $values['image_path']=$path;
                    }
                    DB::table('products')->where('id',$id)->update($values);
                } elseif($source==='AssetProduct') {
                    DB::table('assets')->where('id',$id)->update(['code'=>$r['ProductCode']?:null,'article_number'=>$r['ArticleNo']?:null,
                        'subcategory_id'=>$subcategories[$r['SubCategoryID']??0]??null,'supplier_id'=>$suppliers[$r['SupplierID']??0]??null,
                        'brand_id'=>$brands[$r['BrandID']??0]??null,'unit'=>$r['Unit']??null,'sale_price'=>$r['SalesPrice']??null,
                        'description'=>$r['ProductDescription']??null,'minimum_quantity'=>$r['MinimumAlertQuantity']??null]);
                } elseif($source==='Employee') {
                    DB::table('employees')->where('id',$id)->update(['email'=>$r['EmployeeEmail']??null,
                        'joining_at'=>$r['JoiningDate']??null,'salary'=>$r['EmployeeSalary']??null]);
                } elseif($source==='CompanyInformation') {
                    $values=['proprietor'=>$r['ProprietorName']??null,
                        'vat_number'=>$r['VatNo']??null,'trade_license'=>$r['TradeLicense']??null,'tin_number'=>$r['TinNo']??null,
                        'website'=>$r['Website']??null,'fax'=>$r['Fax']??null,'vat_rate'=>$r['VatRate']??null];
                    $logo=base64_decode($r['Logo']??'',true);
                    if($logo && @getimagesizefromstring($logo)) {
                        $path='legacy-media/company/'.$id.'.bin';
                        Storage::disk('local')->put($path,$logo); $values['logo_path']=$path;
                    }
                    DB::table('company')->where('id',$id)->update($values);
                } elseif($source==='Reservation') {
                    DB::table('reservations')->where('id',$id)->update(['ends_at'=>$r['EndTime']??null,
                        'unit_price'=>$r['ReservationPrice']??null,'discount'=>null,'remarks'=>$r['Remarks']??null]);
                } elseif($source==='ReservationSettings') {
                    DB::table('reservation_settings')->where('id',$id)->update(['type'=>$r['ReservationType']??null,
                        'price'=>$r['ReservationPrice']??null,'discount'=>$r['ReservationDiscount']??null,'description'=>$r['ReservationDescription']??null]);
                } else DB::table('documents')->where('id',$id)->update(['vat_rate'=>$r['VATRate']??null]);
                $count++;
            }
        }
        foreach(['BankReconciliation','ProductionCost'] as $source) {
            $module='legacy_book_'.strtolower($source);
            $done=DB::table('legacy_id_maps')->where('module',$module)->pluck('record_id','legacy_id');
            foreach(DB::table('legacy_archive')->where('source_table',$source)->orderBy('id')->cursor() as $entry) {
                $r=json_decode($entry->payload,true,512,JSON_THROW_ON_ERROR);
                $old=(string)($r[$source.'ID']??''); if(isset($done[$old])) continue;
                $isBank=$source==='BankReconciliation';
                $target=DB::table('legacy_id_maps')->where('module',$isBank?'banks':'production_titles')
                    ->where('legacy_id',(string)($r[$isBank?'AccountNumberID':'CostTitleID']??''))->value('record_id');
                $date=$r[$isBank?'BankReconciliationDate':'Date']??null;
                if(!$target || !$date) continue;
                if($isBank) $id=DB::table('bank_book_entries')->insertGetId([
                    'bank_id'=>$target,'entry_date'=>substr($date,0,10),'deposit'=>$r['Deposit']??0,
                    'withdraw'=>$r['Withdraw']??0,'initial'=>(bool)($r['IsInitialBalance']??false),
                    'reference'=>$r['Refference']??null,'remarks'=>$r['Remarks']??null,'created_at'=>now(),'updated_at'=>now()
                ]);
                else $id=DB::table('production_cost_entries')->insertGetId(['title_id'=>$target,
                    'entry_date'=>substr($date,0,10),'batch_no'=>$r['BatchNo']??null,'amount'=>$r['CostAmount']??0,
                    'created_at'=>now(),'updated_at'=>now()]);
                DB::table('legacy_id_maps')->insert(['module'=>$module,'legacy_id'=>$old,'record_id'=>$id]);
                $count++;
            }
        }
        $linked=0;
        foreach(['CustomerLedger'=>'customer','SupplierLedger'=>'supplier'] as $source=>$partyType) {
            $ledgerMap=DB::table('legacy_id_maps')->where('module','legacy_'.strtolower($source))->pluck('record_id','legacy_id');
            $partyMap=DB::table('legacy_id_maps')->where('module',$partyType==='customer'?'customers':'suppliers')->pluck('record_id','legacy_id');
            foreach(DB::table('legacy_archive')->where('source_table',$source)->orderBy('id')->cursor() as $entry) {
                $r=json_decode($entry->payload,true,512,JSON_THROW_ON_ERROR);
                $ledger=$ledgerMap[(string)($r[$source.'ID']??'')]??null;
                $party=$partyMap[(string)($r[$partyType==='customer'?'CustomerID':'SupplierID']??'')]??null;
                $number=(string)($r['InvoiceNo']??'');
                if(!$ledger || !$party || $number==='') continue;
                if(str_starts_with($number,'Sales-Pay-')) $number=substr($number,10);
                $docs=DB::table('documents')->where('kind',$partyType==='customer'?'sale':'purchase')
                    ->where('party_id',$party)->where('reference',$number)->pluck('id');
                if($docs->count()===1) {
                    DB::table('ledger_entries')->where('id',$ledger)->update(['document_id'=>$docs->first()]);
                    $linked++;
                }
            }
        }
        $rooms=DB::table('legacy_id_maps')->where('module','legacy_locations')->pluck('record_id','legacy_id');
        $warehouses=[]; $floors=[]; $roomRows=[];
        foreach(['LocationWarehouse','LocationFloor','LocationRoom'] as $source) {
            foreach(DB::table('legacy_archive')->where('source_table',$source)->orderBy('id')->cursor() as $entry) {
                $r=json_decode($entry->payload,true,512,JSON_THROW_ON_ERROR);
                if($source==='LocationWarehouse') $warehouses[$r['LocationWarehouseID']]=$r['LocationWarehouseName']??'';
                elseif($source==='LocationFloor') $floors[$r['LocationFloorID']]=$r['LocationFloorName']??'';
                else $roomRows[$r['LocationRoomID']]=$r;
            }
        }
        foreach($roomRows as $old=>$r) {
            if(isset($rooms[$old])) continue;
            $id=DB::table('locations')->insertGetId(['name'=>mb_substr($r['LocationRoomName']?:'Room '.$old,0,190),
                'warehouse'=>$warehouses[$r['LocationWarehouseID']]??null,'floor'=>$floors[$r['LocationFloorID']]??null,
                'room'=>$r['LocationRoomName']??null,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('legacy_id_maps')->insert(['module'=>'legacy_locations','legacy_id'=>(string)$old,'record_id'=>$id]);
            $rooms[$old]=$id;
        }
        $stockMap=DB::table('legacy_id_maps')->where('module','legacy_stock')->pluck('record_id','legacy_id');
        $located=0;
        foreach(DB::table('legacy_archive')->where('source_table','Stock')->orderBy('id')->cursor() as $entry) {
            $r=json_decode($entry->payload,true,512,JSON_THROW_ON_ERROR);
            $room=$roomRows[$r['CellID']??0]??null;
            $stock=$stockMap[(string)($r['StockID']??'')]??null;
            if(!$room || !$stock || !isset($rooms[$r['CellID']])) continue;
            if((int)($r['FloorID']??0)!==(int)($room['LocationWarehouseID']??-1) ||
               (int)($r['RackID']??0)!==(int)($room['LocationFloorID']??-1)) continue;
            DB::table('stock_movements')->where('id',$stock)->update(['location_id'=>$rooms[$r['CellID']]]);
            $located++;
        }
        $this->info("Linked $linked ledger entries and mapped $located stock locations.");
        $this->info("Enriched $count mapped records."); return 0;
    }
}
