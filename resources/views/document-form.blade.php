@extends('layout')
@section('content')
<h1>New {{ $kind==='sale'?'sale':$kind }}</h1>
<form method="post" action="{{ route('document.save',$kind) }}" class="panel" id="document-form">@csrf
<input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
<div class="fields"><div><label>Date</label><input type="date" name="date" value="{{ old('date',date('Y-m-d')) }}" required></div>
<div><label>{{ $kind!=='purchase'?'Customer':'Supplier' }}</label><select name="party_id" @required(in_array($kind,['purchase','entertainment']))><option value="">Select</option>@foreach($parties as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
<div><label>Reference</label><input name="reference"></div>
<div><label>Stock location</label><select name="location_id"><option value="">Unspecified</option>
@foreach($locations as $id=>$name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select></div>
@if($kind==='sale')<div><label>Table</label><input name="table_name" list="table-list" value="{{ old('table_name',request('table')) }}"><datalist id="table-list">@foreach($tables as $t)<option value="{{ $t }}">@endforeach</datalist></div><div><label>Waiter</label><input name="waiter"></div>@endif</div>
@if($kind==='sale')
<h2>Product menu</h2>
<div class="fields">
<div><label>Search products</label><input id="product-search" placeholder="Product name"></div>
<div><label>Category</label><select id="product-category"><option value="">All categories</option>
@foreach($categories as $id=>$name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select></div>
</div>
<div id="product-menu" class="product-menu"></div>
@endif
<h2>Items</h2><div class="tablewrap"><table><thead><tr><th>Product</th><th>Quantity</th><th>Price</th><th>Total</th><th></th></tr></thead><tbody id="lines"></tbody></table></div>
<p><button type="button" id="add-line" class="quiet">Add item</button></p>
<div class="fields"><div><label>Discount amount</label><input name="discount" id="discount" type="number" min="0" step=".01" value="0"></div>
@if($kind!=='purchase')<div><label>VAT %</label><input name="vat_rate" id="vat" type="number" min="0" max="100" step=".01" value="0"></div>@endif
<div><label>Paid amount</label><input name="paid" id="paid" type="number" min="0" step=".01" value="0"></div>
<div><label>Remarks</label><input name="remarks"></div></div>
<p class="metric">Total <span id="total">0.00</span> <button type="button" class="quiet" onclick="document.getElementById('paid').value=document.getElementById('total').textContent">Paid in full</button></p>
@if($kind==='sale')<label><input type="checkbox" name="kitchen" value="1"> Send kitchen order</label>@endif
<p><button>Save {{ $kind }}</button></p></form>
@endsection
@push('scripts')
@php
    $productMenuData=$products->map(fn($p)=>[
        'id'=>$p->id,'name'=>$p->name,'category'=>$p->category_id,
        'image'=>!empty($p->image_path),'price'=>$kind!=='purchase'?$p->sale_price:$p->purchase_price
    ]);
@endphp
<script>
const products=@json($productMenuData);
const body=document.getElementById('lines'); let seq=0;
function recalc(){let sum=0;body.querySelectorAll('tr').forEach(r=>{let n=Number(r.querySelector('.qty').value)*Number(r.querySelector('.price').value);n=Math.round(n*100)/100;r.querySelector('.line-total').textContent=n.toFixed(2);sum+=n});let d=Number(document.getElementById('discount').value),v=Number(document.getElementById('vat')?.value||0);document.getElementById('total').textContent=((sum-d)*(1+v/100)).toFixed(2)}
function addLine(productId=null){
if(productId){for(const row of body.querySelectorAll('tr')){if(row.querySelector('select').value==productId){row.querySelector('.qty').value=Number(row.querySelector('.qty').value)+1;recalc();return}}}
let i=seq++,r=document.createElement('tr');
let select=document.createElement('select');select.name='lines['+i+'][product_id]';select.required=true;select.add(new Option('Select product',''));products.forEach(p=>select.add(new Option(p.name,p.id)));
let td=document.createElement('td');td.append(select);r.append(td);
for(let [cls,key,val,step,min] of [['qty','quantity',1,'.001','0.001'],['price','price',0,'.01','0']]){let cell=document.createElement('td'),input=document.createElement('input');input.type='number';input.className=cls;input.name='lines['+i+']['+key+']';input.value=val;input.step=step;input.min=min;input.required=true;cell.append(input);r.append(cell)}
let total=document.createElement('td');total.className='line-total';r.append(total);
let cell=document.createElement('td'),remove=document.createElement('button');remove.type='button';remove.textContent='Remove';remove.className='quiet';remove.onclick=()=>{r.remove();recalc()};cell.append(remove);r.append(cell);
select.onchange=()=>{r.querySelector('.price').value=products.find(p=>p.id==select.value)?.price||0;recalc()};r.oninput=recalc;body.append(r);
if(productId){select.value=productId;select.onchange()}recalc()}
document.getElementById('add-line').onclick=()=>addLine();document.getElementById('document-form').oninput=recalc;
const menu=document.getElementById('product-menu');
if(menu){
 const search=document.getElementById('product-search'),category=document.getElementById('product-category');
 function renderMenu(){menu.replaceChildren();const term=search.value.toLowerCase();
 products.filter(p=>p.name.toLowerCase().includes(term)&&(!category.value||p.category==category.value)).forEach(p=>{
 let button=document.createElement('button');button.type='button';button.className='product-tile';
 if(p.image){let img=document.createElement('img');img.src='/products/'+p.id+'/image';img.alt='';img.loading='lazy';button.append(img)}
 let name=document.createElement('strong');name.textContent=p.name;button.append(name);
 let price=document.createElement('span');price.textContent=Number(p.price).toFixed(2);button.append(price);
 button.onclick=()=>addLine(p.id);menu.append(button);
 })}search.oninput=renderMenu;category.onchange=renderMenu;renderMenu();
}else addLine();
</script>
@endpush
