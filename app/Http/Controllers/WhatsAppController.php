<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;

class WhatsAppController extends Controller
{
    public static function enabled(): bool
    {
        $config = config('services.whatsapp');
        return filled($config['token']) && filled($config['pin'])
            && preg_match('/^[0-9]+$/D', (string) $config['sender'])
            && preg_match('/^v[0-9]+[.][0-9]+$/D', (string) $config['version']);
    }

    public static function message(object $sale): string
    {
        $rows = ['MedCare | Sales receipt', $sale->invoice_number.' · '.$sale->sale_date];
        foreach (array_merge([$sale], json_decode($sale->additional_items ?? '[]')) as $item) {
            $rows[] = sprintf('%s × %d @ ₹%s = ₹%s', $item->medicine, $item->quantity,
                number_format($item->unit_price, 2), number_format($item->quantity * $item->unit_price, 2));
        }
        if ($sale->discount_paise) {
            $rows[] = 'Discount: ₹'.number_format($sale->discount_paise / 100, 2);
        }
        $rows[] = 'Total: ₹'.number_format($sale->total_amount, 2).' · '.($sale->payment_method ?? 'Payment unspecified');
        return implode(PHP_EOL, $rows);
    }

    public function send(Request $request, int $id)
    {
        abort_unless(self::enabled(), 403);
        $config = config('services.whatsapp');
        abort_unless(hash_equals((string) $config['pin'], (string) $request->input('counter_pin')), 403);
        $phone = preg_replace('/[ ()+-]/', '', (string) $request->input('phone'));
        $back = redirect()->route('receipt', $id);
        if (!preg_match('/^[1-9][0-9]{7,14}$/D', $phone) || !$request->boolean('consent')) {
            return $back->with('wa', 'Check the international number and customer permission.');
        }
        $sale = DB::table('sales')->find($id);
        abort_unless($sale, 404);
        $text = self::message($sale);
        if (mb_strlen($text) > 4096) {
            return $back->with('wa','Receipt too long. Use Print to save a PDF and attach it in WhatsApp.');
        }
        $key = 'receipt-send-'.$id.'-'.hash('sha256', $phone);
        if (!Cache::add($key, true, 60)) {
            return $back->with('wa','Recent send attempt. Check WhatsApp before retrying in one minute.');
        }
        try {
            $result = Http::withToken($config['token'])->withoutRedirecting()->timeout(12)
                ->post('https://graph.facebook.com/'.$config['version'].'/'.$config['sender'].'/messages', [
                    'messaging_product'=>'whatsapp', 'to'=>$phone, 'type'=>'text',
                    'text'=>['body'=>$text, 'preview_url'=>false],
                ]);
        } catch (ConnectionException $e) {
            return $back->with('wa','Send status unknown. Check WhatsApp before retrying.');
        }
        return $back->with('wa', $result->successful() && $result->json('messages.0.id')
            ? 'WhatsApp accepted the receipt for the number ending '.substr($phone,-4).'. Delivery pending.'
            : 'WhatsApp did not confirm acceptance. Check the conversation and business account.');
    }
}
