<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;
class ImportRestaurantCsv extends Command {
    protected $signature='restaurant:import {module} {file} {--apply : Commit new records instead of validating only}';
    protected $description='Validate or import mapped master data from a CSV file';
    public function handle(): int {
        $module=$this->argument('module'); $definition=config('modules.'.$module);
        if(!is_array($definition) || !array_key_exists($module,config('modules'))) {
            $this->error('Unknown module.'); return 1;
        }
        $file=$this->argument('file');
        if(!is_file($file) || !is_readable($file)) { $this->error('CSV file is not readable.'); return 1; }
        $handle=fopen($file,'r'); $line=1; $created=0; $skipped=0;
        DB::beginTransaction();
        try {
            $head=fgetcsv($handle,0,',','"','');
            if(!$head) throw new RuntimeException('CSV header is missing.');
            $head[0]=preg_replace('/^\\xEF\\xBB\\xBF/','',$head[0]);
            $head=array_map('trim',$head);
            if(!in_array('legacy_id',$head,true) || count($head)!==count(array_unique($head))) throw new RuntimeException('Header must contain a unique legacy_id column.');
            $fields=[]; $rules=[]; $refs=[]; $bools=[];
            foreach(array_slice($definition,1) as $field) {
                [$name,$type]=explode(':',rtrim($field,'?'),2);
                $fields[]=$name;
                $rules[$name]=[str_ends_with($field,'?')?'nullable':'required'];
                if(str_starts_with($type,'ref(')) {
                    $refs[$name]=substr($type,4,-1); $rules[$name][]='integer';
                } else {
                    if($type==='b') $bools[]=$name;
                    $rules[$name][]=match($type){'m','q'=>'numeric','b'=>'boolean','dt'=>'date',default=>'string'};
                    if(in_array($type,['m','q'])) $rules[$name][]='min:0';
                }
            }
            if(array_diff($head,array_merge(['legacy_id'],$fields))) throw new RuntimeException('CSV contains unknown columns.');
            while(($values=fgetcsv($handle,0,',','"',''))!==false) {
                $line++;
                if($values===[null]) continue;
                if(count($values)!==count($head)) throw new RuntimeException('Column count does not match header.');
                $row=array_combine($head,$values); $legacy=trim((string)$row['legacy_id']); unset($row['legacy_id']);
                if($legacy==='' || strlen($legacy)>100) throw new RuntimeException('Invalid legacy_id.');
                if(DB::table('legacy_id_maps')->where('module',$module)->where('legacy_id',$legacy)->exists()) { $skipped++; continue; }
                foreach($row as $key=>$value) if($value==='') $row[$key]=null;
                foreach($refs as $key=>$target) {
                    if(empty($row[$key])) continue;
                    $mapped=DB::table('legacy_id_maps')->where('module',$target)->where('legacy_id',(string)$row[$key])->value('record_id');
                    if(!$mapped) throw new RuntimeException("Unmapped $key. Import $target first.");
                    $row[$key]=$mapped;
                }
                foreach($bools as $key) $row[$key]=$row[$key]??0;
                $v=Validator::make($row,$rules);
                if($v->fails()) throw new RuntimeException($v->errors()->first());
                $id=DB::table($module)->insertGetId($row+['created_at'=>now(),'updated_at'=>now()]);
                DB::table('legacy_id_maps')->insert(['module'=>$module,'legacy_id'=>$legacy,'record_id'=>$id]);
                $created++;
            }
            if($this->option('apply')) DB::commit(); else DB::rollBack();
            $this->info(($this->option('apply')?'Imported':'Validated').' '.$created.' records; skipped '.$skipped.' existing mappings.');
            return 0;
        } catch(Throwable $e) {
            if(DB::transactionLevel()>0) DB::rollBack();
            $this->error("Import failed at CSV line $line: ".$e->getMessage()); return 1;
        } finally { fclose($handle); }
    }
}