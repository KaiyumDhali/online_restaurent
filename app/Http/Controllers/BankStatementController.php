<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
class BankStatementController extends Controller {
    public function index(Request $r) {
        $bank=$r->integer('bank');
        $banks=DB::table('banks')->orderBy('name')->pluck('name','id');
        if(!$bank && $banks->isNotEmpty()) $bank=(int)$banks->keys()->first();
        $rows=DB::table('bank_statement_lines')->where('bank_id',$bank)->orderByDesc('entry_date')->orderByDesc('id')->paginate(25)->withQueryString();
        $entries=DB::table('bank_book_entries')->where('bank_id',$bank)
            ->whereNotIn('id',DB::table('bank_statement_lines')->whereNotNull('matched_entry_id')->select('matched_entry_id'))
            ->orderByDesc('entry_date')->get();
        return view('bank-statement',compact('bank','banks','rows','entries'));
    }
    public function import(Request $r) {
        $d=$r->validate(['bank_id'=>'required|integer|exists:banks,id','file'=>'required|file|max:5120']);
        $file=$r->file('file'); $hash=hash_file('sha256',$file->getRealPath());
        $f=fopen($file->getRealPath(),'r'); $count=0;
        try {
            $header=fgetcsv($f,0,',','"','');
            if(!$header) throw ValidationException::withMessages(['file'=>'CSV header is missing.']);
            $header=array_map('trim',$header); $header[0]=preg_replace('/^\xEF\xBB\xBF/','',$header[0]);
            $expected=['date','deposit','withdraw','reference','description'];
            if($header!==$expected) throw ValidationException::withMessages(['file'=>'Expected date,deposit,withdraw,reference,description.']);
            DB::transaction(function() use($f,$header,$hash,$d,&$count) {
                $line=1;
                while(($values=fgetcsv($f,0,',','"',''))!==false) {
                    $line++; if($values===[null]) continue;
                    if($line>10001 || count($values)!==5) throw ValidationException::withMessages(['file'=>"Invalid CSV at row $line."]);
                    $row=array_combine($header,$values);
                    $row['deposit']=$row['deposit']===''?0:$row['deposit'];
                    $row['withdraw']=$row['withdraw']===''?0:$row['withdraw'];
                    $v=Validator::make($row,['date'=>'required|date_format:Y-m-d','deposit'=>'required|numeric|min:0',
                        'withdraw'=>'required|numeric|min:0','reference'=>'nullable|string|max:190','description'=>'nullable|string|max:4000']);
                    if($v->fails() || (((float)$row['deposit']>0)===((float)$row['withdraw']>0)))
                        throw ValidationException::withMessages(['file'=>"Invalid amounts or date at row $line."]);
                    $key=hash('sha256',$d['bank_id'].':'.$hash.':'.$line);
                    if(DB::table('bank_statement_lines')->where('import_key',$key)->exists()) continue;
                    DB::table('bank_statement_lines')->insert(['bank_id'=>$d['bank_id'],'entry_date'=>$row['date'],
                        'deposit'=>$row['deposit'],'withdraw'=>$row['withdraw'],'reference'=>$row['reference']?:null,
                        'description'=>$row['description']?:null,'import_key'=>$key,'created_at'=>now(),'updated_at'=>now()]);
                    $count++;
                }
            });
        } finally {fclose($f);}
        return redirect()->route('bank.statement',['bank'=>$d['bank_id']])->with('message',"$count statement lines imported.");
    }
    public function match(Request $r,int $id) {
        $d=$r->validate(['entry_id'=>'required|integer|exists:bank_book_entries,id']);
        $bank=DB::transaction(function() use($id,$d) {
            $line=DB::table('bank_statement_lines')->where('id',$id)->lockForUpdate()->first();
            abort_unless($line,404);
            $entry=DB::table('bank_book_entries')->where('id',$d['entry_id'])->lockForUpdate()->first();
            if(!$entry || $line->matched_entry_id || $entry->bank_id!=$line->bank_id ||
                number_format((float)$entry->deposit,2,'.','')!==number_format((float)$line->deposit,2,'.','') ||
                number_format((float)$entry->withdraw,2,'.','')!==number_format((float)$line->withdraw,2,'.','') ||
                DB::table('bank_statement_lines')->where('matched_entry_id',$entry->id)->exists())
                throw ValidationException::withMessages(['entry_id'=>'Choose an unmatched entry for the same account and amount.']);
            DB::table('bank_statement_lines')->where('id',$id)->update(['matched_entry_id'=>$entry->id,'updated_at'=>now()]);
            return $line->bank_id;
        },3);
        return redirect()->route('bank.statement',['bank'=>$bank])->with('message','Statement line matched.');
    }
    public function unmatch(int $id) {
        $line=DB::table('bank_statement_lines')->where('id',$id)->first(); abort_unless($line,404);
        DB::table('bank_statement_lines')->where('id',$id)->update(['matched_entry_id'=>null,'updated_at'=>now()]);
        return redirect()->route('bank.statement',['bank'=>$line->bank_id])->with('message','Match removed.');
    }
}
