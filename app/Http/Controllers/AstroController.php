<?php


namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class AstroController extends Controller
{
    public function index()
    {
        return Inertia::render('Welcome', [
            'wallet' => env('YOOMONEY_WALLET')
        ]);
    }

    // Создаем запись о намерении оплатить
    public function createOrder(Request $request)
    {
        $orderId = strtoupper(Str::random(6));

        Payment::create([
            'order_id' => $orderId,
            'user_name' => $request->name,
            'birth_date' => $request->birthDate,
            'is_paid' => false
        ]);

        return response()->json(['orderId' => $orderId]);
    }

    // Проверка статуса оплаты для фронтенда (Vue)
    public function checkPayment($orderId)
    {
        // Находим платеж по ID заказа
        $payment = Payment::where('order_id', $orderId)->first();

        if ($payment && $payment->is_paid) {
            return response()->json(['status' => true]);
        }

        return response()->json(['status' => false]);
    }

    // ПРИЕМ УВЕДОМЛЕНИЯ ОБ ОПЛАТЕ (WEBHOOK)
    public function handleWebhook(Request $request)
    {
        $secret = env('YOOMONEY_SECRET');

        // Формула проверки подлинности от ЮMoney
        $str = $request->notification_type . '&' .
            $request->operation_id . '&' .
            $request->amount . '&' .
            $request->currency . '&' .
            $request->datetime . '&' .
            $request->sender . '&' .
            $request->codepro . '&' .
            $secret . '&' .
            $request->label; // Здесь будет наш order_id

        $hash = sha1($str);

        // Сравниваем наш хеш с тем, что прислал ЮMoney
        if ($hash === $request->sha1_hash) {
            $payment = Payment::where('order_id', $request->label)->first();

            if ($payment) {
                $payment->update(['is_paid' => true]);
                Log::info("Оплата подтверждена для заказа: " . $request->label);
            }
        }

        return response('OK', 200);
    }
}
