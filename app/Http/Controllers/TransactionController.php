<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Product;
use App\Models\Client;
use App\Jobs\ProcessPaymentJob;
use App\Models\TransactionProduct;
use App\Services\GatewayService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransactionController extends Controller
{

    public function __construct()
    
    {
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
            'cardNumber' => 'required|string|size:16',
            'cvv' => 'required|string|min:3|max:4',
        ]);

        // Calcular valor total
        $amount = 0;
        foreach ($data['products'] as $item) {
            $product = Product::findOrFail($item['product_id']);
            $amount += $product->amount * $item['quantity'];
        }

        $transaction = Transaction::create([
            'client_id' => $data['client_id'],
            'status' => 'pending',
            'amount' => $amount,
            'card_last_numbers' => substr($data['cardNumber'], -4),
        ]);

        foreach ($data['products'] as $item) {
            TransactionProduct::create([
                'transaction_id' => $transaction->id,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
            ]);
        }
        // Dispara job assíncrona
        ProcessPaymentJob::dispatch($transaction, $data);
        //die('ok');

        return response()->json([
            'message' => 'Transação criada com sucesso, processando pagamento...',
            'transaction_id' => $transaction->id
        ], 201);
    }

    public function refund($id)
    {
        try {
            $transaction = Transaction::with('gateway')->findOrFail($id);

            if (!$transaction->gateway) {
                return response()->json(['error' => 'Gateway não associado a esta transação.'], 400);
            }

            $gatewayService = new GatewayService();
            $response = $gatewayService->processRefund($transaction);

            return response()->json(['message' => 'Reembolso processado com sucesso', 'data' => $response]);
        } catch (\Throwable $e) {
            Log::error("💥 Erro no reembolso: {$e->getMessage()}");
            return response()->json(['error' => 'Erro ao processar reembolso.'], 500);
        }
    }



    public function getByClient($clientId)
    {
        $transactions = Transaction::with(['client', 'products'])
            ->where('client_id', $clientId)
            ->get();

        if ($transactions->isEmpty()) {
            return response()->json(['message' => 'Nenhuma transação encontrada para este cliente.'], 404);
        }

        //die($transactions);
        return response()->json([
            'client' => [
                'id' => $transactions->first()->client->id,
                'name' => $transactions->first()->client->name,
                'email' => $transactions->first()->client->email,
            ],
            'transactions' => $transactions->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'status' => $transaction->status,
                    'amount' => (float) $transaction->amount,
                    'card_last_numbers' => $transaction->card_last_numbers,
                    'created_at' => $transaction->created_at,
                    'products' => $transaction->products
                        ? $transaction->products->map(function ($product) {
                            return [
                                'id' => $product->id,
                                'name' => $product->name,
                                'quantity' => $product->pivot->quantity ?? 1,
                            ];
                        })
                        : [],
                ];
            }),
        ]);

    }

    // endpoints protegidos (listar todas, detalhe, refund)
    public function index(Request $request)
    {
        // only authenticated
        $transactions = Transaction::with('client','transactionProducts.product')->paginate(20);
        return response()->json($transactions);
    }

    public function show($id)
    {
        $transaction = Transaction::with('client','transactionProducts.product')->find($id);
        if (!$transaction) return response()->json(['message' => 'Transação não encontrada'], 404);
        return response()->json($transaction);
    }

}
