<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class BooksController extends Controller {
    public function bank(Request $r) {
        $id=$r->integer('bank');
        $q=DB::table('bank_book_entries as e')->join('banks as b','b.id','=','e.bank_id')->select('e.*','b.name');
        if($id) $q->where('e.bank_id',$id);
        $balances=DB::table('banks as b')->leftJoin('bank_book_entries as e','b.id','=','e.bank_id')
            ->select('b.id','b.name')->selectRaw('COALESCE(SUM(e.deposit-e.withdraw),0) AS balance')->groupBy('b.id','b.name')->get();
        return view('bank-book',['rows'=>$q->orderByDesc('e.id')->paginate(25)->withQueryString(),'balances'=>$balances,'banks'=>DB::table('banks')->pluck('name','id'),'selected'=>$id]);
    }
    public function bankSave(Request $r) {
        $d=$r->validate(['bank_id'=>'required|integer|exists:banks,id','entry_date'=>'required|date',
            'deposit'=>'required|numeric|min:0','withdraw'=>'required|numeric|min:0',
            'initial'=>'nullable|boolean','reference'=>'nullable|string|max:190','remarks'=>'nullable|string|max:4000']);
        if(((float)$d['deposit']>0)===((float)$d['withdraw']>0)) return back()->withErrors(['amount'=>'Enter either a deposit or a withdrawal.'])->withInput();
        $d['initial']=$r->boolean('initial');
        DB::table('bank_book_entries')->insert($d+['created_at'=>now(),'updated_at'=>now()]);
        return redirect()->route('bank.book',['bank'=>$d['bank_id']])->with('message','Bank entry posted.');
    }
    public function costs() {
        return view('production-costs',['rows'=>DB::table('production_cost_entries as e')->join('production_titles as t','t.id','=','e.title_id')->select('e.*','t.name')->orderByDesc('e.id')->paginate(25),
            'titles'=>DB::table('production_titles')->pluck('name','id')]);
    }
    public function costSave(Request $r) {
        $d=$r->validate(['title_id'=>'required|integer|exists:production_titles,id','entry_date'=>'required|date','batch_no'=>'nullable|string|max:190','amount'=>'required|numeric|gt:0']);
        DB::table('production_cost_entries')->insert($d+['created_at'=>now(),'updated_at'=>now()]);
        return redirect()->route('production.costs')->with('message','Production cost posted.');
    }
}