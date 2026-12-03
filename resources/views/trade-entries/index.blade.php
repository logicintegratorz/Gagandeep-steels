<x-app-layout title="Sales & Purchase">
<link rel="stylesheet" href="{{ asset('css/trade-entries.css').'?v='.filemtime(public_path('css/trade-entries.css')) }}">
<main class="trade-page">
 <section class="panel trade-panel">
  <header class="trade-heading"><h1>Sales &amp; Purchase</h1></header>
  <nav class="trade-tabs" aria-label="Transaction type"><a class="{{ $type === '' ? 'is-active' : '' }}" href="{{ route('trade-entries.index') }}">All entries</a><a class="{{ $type === 'purchase' ? 'is-active' : '' }}" href="{{ route('trade-entries.index', ['type' => 'purchase']) }}">Purchase</a><a class="{{ $type === 'sale' ? 'is-active' : '' }}" href="{{ route('trade-entries.index', ['type' => 'sale']) }}">Sale</a></nav>
  @if($type !== '')
  @if($migrationPending)<p class="trade-setup-notice"><strong>Setup pending:</strong> the Sales &amp; Purchase database table has not been created yet. Run <code>php artisan migrate</code> using the PHP runtime that runs this CRM.</p>@endif
  <form class="trade-form" method="POST" action="{{ route('trade-entries.store') }}">@csrf
   <label>Entry type<select name="type" required><option value="purchase" @selected(old('type', $type ?: 'purchase') === 'purchase')>Purchase</option><option value="sale" @selected(old('type', $type) === 'sale')>Sale</option></select></label>
   <label>Product<select name="product_id" required data-trade-product><option value="">Select product</option>
    @foreach($products as $product)
     <option value="{{ $product->id }}" @selected((string)old('product_id') === (string)$product->id)>{{ $product->name }} · {{ $product->unit }}</option>
    @endforeach
   </select></label>
   <label>Item / size<select name="product_size_id" data-trade-size><option value="">Select item or size</option>
    @foreach($products as $product)
     @foreach($product->sizes as $size)
      <option value="{{ $size->id }}" data-product="{{ $product->id }}" @selected((string)old('product_size_id') === (string)$size->id)>{{ $size->size ?: 'Unspecified size' }}</option>
     @endforeach
    @endforeach
   </select></label>
   <label><span data-party-label>Supplier / customer</span><input name="party_name" list="trade-parties" value="{{ old('party_name') }}" maxlength="150" placeholder="Select or enter supplier"></label>
   <label>Quantity<input type="number" step="0.001" min="0.001" name="quantity" value="{{ old('quantity') }}" required></label>
   <label>Rate<input type="number" step="0.001" min="0" name="rate" value="{{ old('rate') }}" required></label>
   <label>Loading date<input type="date" name="loading_date" value="{{ old('loading_date', now('Asia/Kolkata')->toDateString()) }}"></label>
   <label>Station<input name="station" list="trade-stations" value="{{ old('station') }}" maxlength="120" placeholder="Select or enter station"></label>
   <div class="trade-extra-fields"><label>Broker<input name="broker" list="trade-brokers" value="{{ old('broker') }}" maxlength="120" placeholder="Select or enter broker"></label><label>Bhatti rate<input type="number" step="0.001" min="0" name="bhatti_rate" value="{{ old('bhatti_rate') }}"></label></div>
   <fieldset class="trade-option" data-trade-option="loading"><legend><label><input type="checkbox" name="has_loading" value="1" @checked(old('has_loading'))> Loading</label></legend><div class="trade-option-fields" hidden><label>Laborer name<input name="labour_name" value="{{ old('labour_name') }}" maxlength="120"></label><label>Rate<input type="number" step="0.001" min="0" name="labour_rate" value="{{ old('labour_rate') }}"></label></div></fieldset>
   <fieldset class="trade-option" data-trade-option="freight"><legend><label><input type="checkbox" name="has_freight" value="1" @checked(old('has_freight'))> Freight</label></legend><div class="trade-option-fields" hidden><label>Transporter<input name="transporter" value="{{ old('transporter') }}" maxlength="150"></label><label>Party rate<input type="number" step="0.001" min="0" name="party_rate" value="{{ old('party_rate') }}"></label></div></fieldset>
   <label class="trade-notes">Notes<textarea name="notes" rows="2" maxlength="10000">{{ old('notes') }}</textarea></label>
   <div class="trade-actions"><button class="button primary" @disabled($migrationPending)>Save entry</button></div>
  </form>
  <datalist id="trade-parties">
   @foreach($parties as $party)
    <option value="{{ $party }}">
   @endforeach
  </datalist>
  <datalist id="trade-stations">
   @foreach($stations as $station)
    <option value="{{ $station }}">
   @endforeach
  </datalist>
  <datalist id="trade-brokers">
   @foreach($brokers as $broker)
    <option value="{{ $broker }}">
   @endforeach
  </datalist>
  @endif
 </section>
  <section class="panel trade-records">
   <header><h2>{{ $type ? ucfirst($type).' entries' : 'All entries' }}</h2><span>{{ $entries->total() }} records</span></header>
   <div class="table-scroll"><table><thead><tr><th>Type</th><th>Loading date</th><th>Product / item</th><th>Supplier / customer</th><th>Quantity</th><th>Rate</th><th>Station</th><th>Broker</th><th>Labour / freight</th></tr></thead><tbody>
    @if($entries->count())
    @foreach($entries as $entry)
     <tr><td><span class="trade-type {{ $entry->type }}">{{ ucfirst($entry->type) }}</span></td><td>{{ $entry->loading_date?->format('d M Y') ?? '—' }}</td><td><strong>{{ $entry->product->name }}</strong><small>{{ $entry->size?->size ?: '—' }}</small></td><td>{{ $entry->party_name ?: '—' }}</td><td>{{ number_format((float)$entry->quantity, 3) }}</td><td>{{ number_format((float)$entry->rate, 3) }}</td><td>{{ $entry->station ?: '—' }}</td><td>{{ $entry->broker ?: '—' }}</td><td><small>Loading: {{ $entry->labour_name ?: '—' }} · {{ $entry->labour_rate ?? '—' }}<br>Freight: {{ $entry->transporter ?: '—' }} · {{ $entry->party_rate ?? '—' }}</small></td></tr>
    @endforeach
    @else
     <tr><td colspan="9" class="trade-empty">No {{ $type ?: '' }} entries yet. Add the first loading entry above.</td></tr>
    @endif
   </tbody></table></div>
  </section>
</main>
<script>document.addEventListener('DOMContentLoaded',()=>{const product=document.querySelector('[data-trade-product]'),size=document.querySelector('[data-trade-size]'),type=document.querySelector('[name=type]'),party=document.querySelector('[data-party-label]');const sync=()=>{[...size.options].forEach(option=>option.hidden=!!option.dataset.product&&option.dataset.product!==product.value);if(size.selectedOptions[0]?.hidden)size.value='';party.textContent=type.value==='sale'?'Customer':'Supplier';};const syncOption=field=>{const box=field.querySelector('.trade-option-fields'),check=field.querySelector('input[type=checkbox]'),inputs=box.querySelectorAll('input');box.hidden=!check.checked;inputs.forEach(input=>input.disabled=!check.checked);};product?.addEventListener('change',sync);type?.addEventListener('change',sync);document.querySelectorAll('[data-trade-option]').forEach(field=>{field.querySelector('input[type=checkbox]').addEventListener('change',()=>syncOption(field));syncOption(field);});sync();});</script>
</x-app-layout>
