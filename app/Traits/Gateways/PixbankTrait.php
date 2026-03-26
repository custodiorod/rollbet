<?php

namespace App\Traits\Gateways;

use App\Helpers\Core as Helper;
use App\Models\AffiliateHistory;
use App\Models\AffiliateLogs;
use App\Models\AffiliateWithdraw;
use App\Models\ConfigRoundsFree;
use App\Models\Deposit;
use App\Models\Gateway;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Notifications\NewDepositNotification;
use App\Services\PlayFiverService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

trait PixbankTrait
{
    protected static string $uriPixbank;
    protected static string $clientPixbank;
    protected static string $secretPixbank;
    protected static string $withdrawKeyPixbank;

    private static function generateCredentialsPixbank(): void
    {
        $gateway = Gateway::first();

        if (! empty($gateway)) {
            self::$uriPixbank = rtrim($gateway->getAttributes()['pixbank_uri'] ?? 'https://api.pixbankbrasil.com/v1', '/');
            self::$clientPixbank = (string) ($gateway->getAttributes()['pixbank_client'] ?? '');
            self::$secretPixbank = (string) ($gateway->getAttributes()['pixbank_secret'] ?? '');
            self::$withdrawKeyPixbank = (string) ($gateway->getAttributes()['pixbank_withdraw_key'] ?? '');
        }
    }

    private static function getPixbankHeaders(array $headers = []): array
    {
        return array_merge([
            'Authorization' => 'Basic ' . base64_encode(self::$clientPixbank . ':' . self::$secretPixbank),
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ], $headers);
    }

    private static function toPixbankCents($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function requestQrcodePixbank($request)
    {
        try {
            $setting = Helper::getSetting();
            $rules = [
                'amount' => ['required', 'numeric', 'min:' . $setting->min_deposit, 'max:' . $setting->max_deposit],
                'cpf' => ['required', 'string', 'max:255'],
            ];

            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json($validator->errors(), 400);
            }

            self::generateCredentialsPixbank();

            if (empty(self::$clientPixbank) || empty(self::$secretPixbank)) {
                return [
                    'status' => false,
                    'error' => 'Credenciais do PixBank n?o configuradas.',
                ];
            }

            $amount = Helper::amountPrepare($request->amount);
            $document = Helper::soNumero($request->cpf);
            $documentType = strlen($document) > 11 ? 'cnpj' : 'cpf';
            $idUnico = uniqid('pixbank_', true);

            $payload = [
                'amount' => self::toPixbankCents($amount),
                'paymentMethod' => 'pix',
                'items' => [[
                    'title' => 'Dep?sito via Pix',
                    'quantity' => 1,
                    'unitPrice' => self::toPixbankCents($amount),
                    'tangible' => false,
                    'externalRef' => $idUnico,
                ]],
                'customer' => [
                    'name' => auth('api')->user()->name,
                    'email' => auth('api')->user()->email,
                    'phone' => preg_replace('/\D+/', '', (string) (auth('api')->user()->phone ?? '')),
                    'document' => [
                        'number' => $document,
                        'type' => $documentType,
                    ],
                ],
                'postbackUrl' => url('/pixbank/callback', [], true) . '?id=' . urlencode($idUnico),
                'externalRef' => $idUnico,
                'ip' => $request->ip(),
            ];

            $response = Http::withHeaders(self::getPixbankHeaders())
                ->post(self::$uriPixbank . '/transactions', $payload);

            if (! $response->successful()) {
                Log::warning('PixBank dep?sito falhou', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'status' => false,
                    'error' => $response->body(),
                ];
            }

            $responseData = $response->json();
            $transactionId = $responseData['id'] ?? $responseData['data']['id'] ?? $responseData['objectId'] ?? null;
            $qrcode = $responseData['pix']['qrcode'] ?? $responseData['data']['pix']['qrcode'] ?? null;

            if (empty($transactionId) || empty($qrcode)) {
                Log::warning('PixBank dep?sito respondeu sem id/qrcode', ['response' => $responseData]);

                return [
                    'status' => false,
                    'error' => 'Resposta inv?lida do PixBank.',
                ];
            }

            self::generateTransactionPixbank($transactionId, $amount, $idUnico);
            self::generateDepositPixbank($transactionId, $amount);

            return [
                'status' => true,
                'idTransaction' => $transactionId,
                'qrcode' => $qrcode,
            ];
        } catch (Exception $e) {
            Log::error('Erro no requestQrcodePixbank', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'Internal Server Error'], 500);
        }
    }

    public static function consultStatusTransactionPixbank(Request $request)
    {
        $transaction = Transaction::where('payment_id', $request->input('idTransaction'))->first();

        if ($transaction != null && $transaction->status) {
            return response()->json(['status' => 'PAID']);
        } elseif ($transaction != null) {
            return response()->json(['status' => 'PENDING']);
        }

        return response()->json(['status' => 'NOT_FOUND'], 404);
    }

    public static function webhookPixbank(Request $request)
    {
        $payload = $request->all();
        Log::info('PixBank webhook recebido', $payload);

        $type = strtolower((string) ($payload['type'] ?? ''));
        $data = $payload['data'] ?? [];

        if ($type === 'transaction') {
            $transactionId = $data['id'] ?? $payload['objectId'] ?? null;
            $status = strtolower((string) ($data['status'] ?? ''));
            $externalRef = $data['externalRef'] ?? $request->query('id');

            if ($transactionId && $externalRef && in_array($status, ['approved', 'paid'], true)) {
                self::finalizePaymentPixbank($transactionId, $externalRef);
            }

            return response()->json([], 200);
        }

        if (in_array($type, ['withdraw', 'transfer'], true)) {
            self::handlePixbankWithdrawWebhook($data, $payload);
            return response()->json([], 200);
        }

        return response()->json([], 200);
    }

    private static function handlePixbankWithdrawWebhook(array $data, array $payload): void
    {
        $paymentId = $data['id'] ?? $payload['objectId'] ?? null;
        $status = strtoupper((string) ($data['status'] ?? ''));

        if (! $paymentId || $status === '') {
            return;
        }

        $withdrawal = Withdrawal::where('payment_id', $paymentId)->first();
        $isAffiliate = false;

        if (! $withdrawal) {
            $withdrawal = AffiliateWithdraw::where('payment_id', $paymentId)->first();
            $isAffiliate = ! empty($withdrawal);
        }

        if (! $withdrawal) {
            return;
        }

        if (in_array($status, ['COMPLETED', 'PROCESSING', 'PENDING_ANALYSIS', 'PENDING_QUEUE'], true)) {
            if ((int) $withdrawal->status === 0) {
                $withdrawal->update(['status' => 1]);
            }
            return;
        }

        if (in_array($status, ['CANCELLED', 'REFUSED'], true)) {
            if ((int) $withdrawal->status != 2) {
                if (! $isAffiliate) {
                    $wallet = Wallet::where('user_id', $withdrawal->user_id)
                        ->where('currency', $withdrawal->currency)
                        ->first();

                    if (! empty($wallet)) {
                        $wallet->increment('balance_withdrawal', $withdrawal->amount);
                    }
                }

                $withdrawal->update(['status' => 2]);
            }
        }
    }

    public static function pixCashOutPixbank($id, $tipo)
    {
        self::generateCredentialsPixbank();

        if (empty(self::$clientPixbank) || empty(self::$secretPixbank) || empty(self::$withdrawKeyPixbank)) {
            Log::warning('PixBank saque sem credenciais completas');
            return false;
        }

        $withdrawal = Withdrawal::find($id);
        if ($tipo === 'afiliado') {
            $withdrawal = AffiliateWithdraw::find($id);
        }

        if (! $withdrawal) {
            return false;
        }

        [$pixKey, $pixKeyType] = self::mapPixbankPixKey($withdrawal->pix_key, $withdrawal->pix_type);

        $payload = [
            'method' => 'fiat',
            'amount' => self::toPixbankCents($withdrawal->amount),
            'netPayout' => false,
            'pixKey' => $pixKey,
            'pixKeyType' => $pixKeyType,
            'postbackUrl' => url('/pixbank/payment', [], true),
            'externalRef' => 'withdraw-' . $withdrawal->id . '-' . ($tipo ?: 'user'),
        ];

        $response = Http::withHeaders(self::getPixbankHeaders([
            'x-withdraw-key' => self::$withdrawKeyPixbank,
        ]))->post(self::$uriPixbank . '/transfers', $payload);

        if (! $response->successful()) {
            Log::warning('PixBank saque falhou', [
                'withdrawal_id' => $withdrawal->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return false;
        }

        $responseData = $response->json();
        $transferId = $responseData['id'] ?? $responseData['data']['id'] ?? $responseData['objectId'] ?? null;

        $withdrawal->update([
            'status' => 1,
            'payment_id' => $transferId,
        ]);

        return true;
    }

    private static function mapPixbankPixKey(string $pixKey, ?string $pixType): array
    {
        $digits = preg_replace('/\D+/', '', $pixKey);

        switch ($pixType) {
            case 'document':
                return [$digits, strlen($digits) > 11 ? 'cnpj' : 'cpf'];
            case 'phoneNumber':
                return [$digits, 'phone'];
            case 'email':
                return [$pixKey, 'email'];
            case 'randomKey':
                return [$pixKey, 'evp'];
            case 'paymentCode':
                return [$pixKey, 'copypaste'];
            default:
                if (filter_var($pixKey, FILTER_VALIDATE_EMAIL)) {
                    return [$pixKey, 'email'];
                }
                if (str_contains($pixKey, '000201')) {
                    return [$pixKey, 'copypaste'];
                }
                if (strlen($digits) == 11) {
                    return [$digits, 'cpf'];
                }
                if (strlen($digits) == 14) {
                    return [$digits, 'cnpj'];
                }
                if (strlen($digits) >= 10 && strlen($digits) <= 13) {
                    return [$digits, 'phone'];
                }
                return [$pixKey, 'evp'];
        }
    }

    public static function finalizePaymentPixbank($idTransaction, $idUnico): bool
    {
        $transaction = Transaction::where('payment_id', $idTransaction)
            ->where('status', 0)
            ->where('idUnico', $idUnico)
            ->first();

        if (! empty($transaction)) {
            $user = User::find($transaction->user_id);
            $wallet = Wallet::where('user_id', $transaction->user_id)->first();

            if (! empty($wallet)) {
                $setting = Setting::first();
                $checkTransactions = Transaction::where('user_id', $transaction->user_id)
                    ->where('status', 1)
                    ->count();

                if ($checkTransactions == 0 || empty($checkTransactions)) {
                    $bonus = Helper::porcentagem_xn($setting->initial_bonus, $transaction->price);
                    $wallet->increment('balance_bonus', $bonus);
                    $wallet->update(['balance_bonus_rollover' => $bonus * $setting->rollover]);
                }

                $configRounds = ConfigRoundsFree::orderBy('value', 'asc')->get();
                foreach ($configRounds as $value) {
                    if ($transaction->price >= $value->value) {
                        $dados = [
                            'username' => $user->email,
                            'game_code' => $value->game_code,
                            'rounds' => $value->spins,
                        ];
                        PlayFiverService::RoundsFree($dados);
                        break;
                    }
                }

                $wallet->update(['balance_deposit_rollover' => $transaction->price * intval($setting->rollover_deposit)]);

                if ($wallet->increment('balance', $transaction->price)) {
                    if ($transaction->update(['status' => 1])) {
                        $deposit = Deposit::where('payment_id', $idTransaction)->where('status', 0)->first();

                        if (! empty($deposit)) {
                            $affHistoryCPA = AffiliateHistory::where('user_id', $user->id)
                                ->where('commission_type', 'cpa')
                                ->where('status', 0)
                                ->first();

                            if (! empty($affHistoryCPA)) {
                                $sponsorCpa = User::find($user->inviter);
                                if (! empty($sponsorCpa)) {
                                    $depositedAmount = $transaction->price;

                                    if ($affHistoryCPA->deposited_amount >= $sponsorCpa->affiliate_baseline || $deposit->amount >= $sponsorCpa->affiliate_baseline) {
                                        $walletCpa = Wallet::where('user_id', $affHistoryCPA->inviter)->first();
                                        if (! empty($walletCpa)) {
                                            $walletCpa->increment('refer_rewards', $sponsorCpa->affiliate_cpa);
                                            $affHistoryCPA->update([
                                                'status' => 1,
                                                'deposited' => $depositedAmount,
                                                'commission_paid' => $sponsorCpa->affiliate_cpa,
                                            ]);
                                            AffiliateLogs::create([
                                                'user_id' => $sponsorCpa->id,
                                                'commission' => $sponsorCpa->affiliate_cpa,
                                                'commission_type' => 'cpa',
                                                'type' => 'increment',
                                            ]);
                                        }
                                    } else {
                                        $affHistoryCPA->update(['deposited_amount' => $transaction->price]);
                                    }
                                }
                            }

                            if ($deposit->update(['status' => 1])) {
                                $admins = User::where('role_id', 0)->get();
                                foreach ($admins as $admin) {
                                    $admin->notify(new NewDepositNotification($user->name, $transaction->price));
                                }

                                return true;
                            }
                        }
                    }
                }
            }
        }

        return false;
    }

    private static function generateDepositPixbank($idTransaction, $amount): void
    {
        $userId = auth('api')->user()->id;
        $wallet = Wallet::where('user_id', $userId)->first();

        Deposit::create([
            'payment_id' => $idTransaction,
            'user_id' => $userId,
            'amount' => $amount,
            'type' => 'pix',
            'currency' => $wallet->currency,
            'symbol' => $wallet->symbol,
            'status' => 0,
        ]);
    }

    private static function generateTransactionPixbank($idTransaction, $amount, $id): void
    {
        $setting = Helper::getSetting();

        Transaction::create([
            'payment_id' => $idTransaction,
            'user_id' => auth('api')->user()->id,
            'payment_method' => 'pix',
            'price' => $amount,
            'currency' => $setting->currency_code,
            'status' => 0,
            'idUnico' => $id,
        ]);
    }
}
