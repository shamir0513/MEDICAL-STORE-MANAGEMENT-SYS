<?php

namespace App\Http\Controllers;
use Illuminate\Validation\ValidationException;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;

class SaleController extends Controller
{
    // Display the medicine sales form
    public function create()
    {
        return view('sales.create', [
            'batches'=>DB::table('batches')->where('stock','>',0)
                ->where('expiry','>=',now('Asia/Kolkata')->toDateString())->orderBy('expiry')->get(),
        ]);
    }

    // Validate medicine sales information
    public function validateSale(Request $request)
    {
        $validated = $request->validate([

            'invoice_number' => 'required|string|max:50|unique:sales,invoice_number',

            'medicine' => 'required|string|max:150',

            'quantity' => 'required|integer|min:1|max:999999',

            'unit_price' => 'required|numeric|min:0.01|decimal:0,2|max:9999999999.99',

            'sale_date' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Kolkata')->toDateString(),
            'payment_method' => 'required|in:Cash,UPI,Card',
            'discount' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999',
            'cash' => 'nullable|numeric|decimal:0,2|min:0|max:999999999999',
            'batch_id' => 'nullable|integer|min:1',
            'items.*.batch_id' => 'nullable|integer|min:1',
            'items' => 'sometimes|array|max:49',
            'items.*' => 'array:medicine,quantity,unit_price,batch_id',
            'items.*.medicine' => 'required|string|max:150',
            'items.*.quantity' => 'required|integer|min:1|max:999999',
            'items.*.unit_price' => 'required|numeric|min:0.01|decimal:0,2|max:9999999999.99',

            'customer_name' => 'exclude_if:walk_in,1|required|string|max:150',

            'prescription_reference' => 'nullable|string|max:100',

        ], [

            'invoice_number.required' =>
                'Please enter the invoice number.',

            'medicine.required' =>
                'Please enter the medicine name.',

            'quantity.required' =>
                'Please enter the quantity sold.',

            'quantity.integer' =>
                'Quantity must be a whole number.',

            'quantity.min' =>
                'Quantity must be at least 1.',

            'unit_price.required' =>
                'Please enter the unit price.',

            'unit_price.numeric' =>
                'Unit price must be a valid number.',

            'unit_price.min' =>
                'Unit price must be greater than zero.',

            'sale_date.required' =>
                'Please select the sale date.',

            'sale_date.date' =>
                'Please enter a valid sale date.',

        ]);

        $extra = array_values($validated['items'] ?? []);
        unset($validated['items']);
        $paise = 0;
        foreach (array_merge([$validated], $extra) as $item) {
            $paise += (int) round($item['unit_price'] * 100) * (int) $item['quantity'];
        }
        if ($paise > 99999999999999) {
            return back()->withInput()->withErrors(['quantity' => 'Invoice total exceeds the supported amount.']);
        }
        $validated['discount_paise'] = (int) round(($validated['discount'] ?? 0) * 100);
        $paise -= $validated['discount_paise'];
        if ($paise < 0) {
            throw ValidationException::withMessages(['discount'=>'Discount exceeds subtotal.']);
        }
        if ($validated['payment_method'] === 'Cash' && isset($validated['cash'])) {
            $validated['cash_paise'] = (int) round($validated['cash'] * 100);
            if ($validated['cash_paise'] < $paise) {
                throw ValidationException::withMessages(['cash'=>'Cash received is less than the bill.']);
            }
        }
        unset($validated['cash'], $validated['discount']);
        $validated['additional_items'] = json_encode($extra, JSON_THROW_ON_ERROR);
        $totalAmount = $paise / 100;
        try {
            $saleId = DB::transaction(function () use ($validated, $extra, $totalAmount) {
                foreach (array_merge([$validated], $extra) as $line) {
                    if (empty($line['batch_id'])) {
                        if (DB::table('batches')->where('medicine',$line['medicine'])->exists()) {
                            throw ValidationException::withMessages(['medicine'=>'Select a batch for '.$line['medicine']]);
                        }
                        continue;
                    }
                    $changed = DB::table('batches')->where('id',$line['batch_id'])
                        ->where('medicine',$line['medicine'])
                        ->where('price_paise',(int) round($line['unit_price'] * 100))
                        ->where('expiry','>=',now('Asia/Kolkata')->toDateString())
                        ->where('stock','>=',$line['quantity'])->decrement('stock',(int)$line['quantity']);
                    if (!$changed) {
                        throw ValidationException::withMessages(['medicine'=>'Check available quantity, price and expiry for '.$line['medicine'].'. Reselect the batch.']);
                    }
                }
                return DB::table('sales')->insertGetId($validated + [
                'total_amount' => $totalAmount,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            return back()->withInput()->withErrors([
                'invoice_number' => 'This invoice number has already been saved.',
            ]);
        }

        return redirect()->route('receipt', $saleId)->with('print_now', $request->boolean('print_bill'))->with('saved_invoice', $validated['invoice_number']);
    }

    public function receipt(int $id)
    {
        $sale = DB::table('sales')->find($id);
        abort_unless($sale, 404);
        $items = array_merge([$sale], json_decode($sale->additional_items ?? '[]'));
        $batches = DB::table('batches')->whereIn('id',array_filter(array_column($items,'batch_id')))->get()->keyBy('id');
        return view('receipt', compact('sale', 'items', 'batches'));
    }

    public function dashboard(Request $request)
    {
        $date = $request->validate(['day' => 'nullable|date_format:Y-m-d'])['day'] ?? null;
        $now = now('Asia/Kolkata');
        $today = $now->toDateString();
        $period = DB::table('sales')->where('sale_date', $date ?: $today);
        $records = DB::table('sales')->orderByDesc('id');
        if ($date) {
            $records->where('sale_date', $date);
        }
        $summary = (clone $period)->selectRaw(
            'count(*) as invoices, sum(quantity) as units, sum(total_amount) as revenue'
        )->first();

        foreach ((clone $period)->whereNotNull('additional_items')->pluck('additional_items') as $json) {
            $summary->units += array_sum(array_column(json_decode($json, true), 'quantity'));
        }
        $term = trim($request->string('q')->toString());

        if ($term !== '' && $request->input('scope') === 'customer') {
            $records->whereRaw('instr(lower(customer_name), lower(?)) > 0', [$term]);
        } elseif ($term !== '') {
            $records->where(function ($query) use ($term) {
                $query->whereRaw('instr(lower(customer_name), lower(?)) > 0', [$term])
                    ->orWhere('invoice_number', 'like', "%$term%")
                ->orWhere('medicine', 'like', "%$term%")
                    ->orWhereRaw("exists (select 1 from json_each(sales.additional_items) where json_extract(json_each.value, '$.medicine') like ?)", ["%$term%"]);
            });
        }

        return view('dashboard', [
            'now' => $now,
            'today' => $today,
            'payments'=>DB::table('sales')->where('sale_date', $today)->selectRaw('payment_method, count(*) as bills, sum(total_amount) as amount')->groupBy('payment_method')->get(),
            'low'=>DB::table('batches')->whereColumn('stock','<=','minimum')->count(),
            'expiring'=>DB::table('batches')->where('stock','>',0)->where('expiry','<=',now('Asia/Kolkata')->addDays(90)->toDateString())->count(),
            'summary' => $summary,
            'sales' => $records->paginate(15)->withQueryString(),
        ]);
    }
}
