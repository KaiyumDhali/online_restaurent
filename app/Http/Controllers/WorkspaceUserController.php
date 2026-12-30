<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
class WorkspaceUserController extends Controller {
    public function index() {
        return view('workspace-users',['rows'=>User::query()->select('id','name','email')->orderBy('name')->paginate(25)]);
    }
    public function save(Request $r,?int $id=null) {
        $user=$id?User::findOrFail($id):new User;
        $data=$r->validate(['name'=>'required|string|max:190','email'=>'required|email|max:190|unique:users,email'.($id?','.$id:''),
            'password'=>($id?'nullable':'required').'|string|min:8']);
        $user->name=$data['name']; $user->email=$data['email'];
        if(!empty($data['password'])) $user->password=Hash::make($data['password']);
        $user->save();
        return redirect()->route('workspace.users')->with('message','User saved.');
    }
    public function form(?int $id=null) {
        return view('workspace-user-form',['user'=>$id?User::findOrFail($id):null]);
    }
}