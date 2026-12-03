<?php

namespace App\Http\Controllers;

use App\Models\{Lead, Product, TradeEntry};
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

final class TradeEntryController
{
    public function index(Request $request)
    {
        $type = $request->string('type')->lower()->value();
        abort_unless(in_array($type, ['', 'purchase', 'sale'], true), 404);
        $products = Product::where('active', true)->with(['sizes' => fn ($query) => $query->orderBy('size')])->orderBy('name')->get();
        $migrationPending = !Schema::hasTable('trade_entries');
        $entries = $migrationPending
            ? new LengthAwarePaginator([], 0, 20)
            : TradeEntry::with(['product', 'size', 'creator'])
                ->when($type !== '', fn ($query) => $query->where('type', $type))
                ->latest('loading_date')->latest('id')->paginate(20)->withQueryString();
        $totals = [
            'purchase' => $migrationPending ? 0 : TradeEntry::where('type', 'purchase')->sum('quantity'),
            'sale' => $migrationPending ? 0 : TradeEntry::where('type', 'sale')->sum('quantity'),
        ];
        $contactParties = Lead::query()->whereNotNull('contact_saved_at')->pluck('company')->filter();
        $parties = $migrationPending ? $contactParties : $contactParties->merge(TradeEntry::whereNotNull('party_name')->pluck('party_name'));
        $stations = $migrationPending ? collect() : TradeEntry::whereNotNull('station')->pluck('station');
        $brokers = $migrationPending ? collect() : TradeEntry::whereNotNull('broker')->pluck('broker');
        $parties = $parties->map(fn ($value) => trim((string) $value))->filter()->unique()->sort()->values();
        $stations = $stations->map(fn ($value) => trim((string) $value))->filter()->unique()->sort()->values();
        $brokers = $brokers->map(fn ($value) => trim((string) $value))->filter()->unique()->sort()->values();
        return view('trade-entries.index', compact('entries', 'products', 'type', 'totals', 'migrationPending', 'parties', 'stations', 'brokers'));
    }

    public function store(Request $request)
    {
        if (!Schema::hasTable('trade_entries')) {
            return redirect()->route('trade-entries.index')->with('error', 'Sales & Purchase setup is pending. Run the database migration first.');
        }
        $data = $request->validate([
            'type' => ['required', Rule::in(['purchase', 'sale'])],
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('active', true)],
            'product_size_id' => ['nullable', 'integer', Rule::exists('product_sizes', 'id')],
            'party_name' => ['nullable', 'string', 'max:150'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'rate' => ['required', 'numeric', 'min:0'],
            'loading_date' => ['nullable', 'date'],
            'station' => ['nullable', 'string', 'max:120'],
            'broker' => ['nullable', 'string', 'max:120'],
            'has_loading' => ['nullable', 'boolean'],
            'labour_name' => ['nullable', 'string', 'max:120'],
            'labour_rate' => ['nullable', 'numeric', 'min:0'],
            'has_freight' => ['nullable', 'boolean'],
            'transporter' => ['nullable', 'string', 'max:150'],
            'party_rate' => ['nullable', 'numeric', 'min:0'],
            'bhatti_rate' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);
        if ($data['product_size_id'] ?? null) {
            $belongsToProduct = Product::whereKey($data['product_id'])->whereHas('sizes', fn ($query) => $query->whereKey($data['product_size_id']))->exists();
            if (!$belongsToProduct) return back()->withInput()->withErrors(['product_size_id' => 'Select a size belonging to the chosen product.']);
        }
        $data['has_loading'] = $request->boolean('has_loading');
        $data['has_freight'] = $request->boolean('has_freight');
        if (!$data['has_loading']) {
            $data['labour_name'] = null;
            $data['labour_rate'] = null;
        }
        if (!$data['has_freight']) {
            $data['transporter'] = null;
            $data['party_rate'] = null;
        }
        unset($data['freight_rate']);
        $data['created_by'] = $request->user()->id;
        TradeEntry::create($data);
        return redirect()->route('trade-entries.index', ['type' => $data['type']])->with('success', ucfirst($data['type']).' entry saved.');
    }
}
