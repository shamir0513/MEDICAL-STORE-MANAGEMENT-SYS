<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockController extends Controller
{
    public function index()
    {
        $batches = DB::table('batches')->orderBy('expiry')->get();
        return view('stock', compact('batches'));
    }

    public function receive(Request $request)
    {
        $data = $request->validate([
            'medicine'=>'required|string|max:150',
            'batch'=>'required|string|max:50',
            'expiry'=>'required|date_format:Y-m-d|after_or_equal:'.now('Asia/Kolkata')->toDateString(),
            'stock'=>'required|integer|min:1|max:999999',
            'minimum'=>'required|integer|min:0|max:999999',
            'price'=>'required|numeric|decimal:0,2|min:0.01|max:99999999',
        ]);
        $data['price_paise'] = (int) round($data['price'] * 100);
        unset($data['price']);
        DB::transaction(function () use ($data) {
            $existing = DB::table('batches')->where('medicine',$data['medicine'])->where('batch',$data['batch'])->first();
            if (!$existing) {
                DB::table('batches')->insert($data);
                return;
            }
            if ($existing->expiry !== $data['expiry']) {
                throw ValidationException::withMessages(['expiry'=>'Expiry differs from the recorded batch. Check the batch number.']);
            }
            DB::table('batches')->where('id',$existing->id)->increment('stock',$data['stock'],[
                'minimum'=>$data['minimum'], 'price_paise'=>$data['price_paise'],
            ]);
        });
        return redirect('/stock')->with('stock_message','Received '.$data['stock'].' units of '.$data['medicine']);
    }
}
