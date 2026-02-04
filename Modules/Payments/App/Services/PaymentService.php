<?php

namespace Modules\Payments\App\Services;

use Modules\Payments\App\Models\Payment;
use Modules\Payments\App\Contracts\PaymentGatewayInterface;
use App\Services\Core\MoneyService;
use App\Events\Payments\PaymentInitiated;
use App\Events\Payments\PaymentPaid;
use App\Events\Payments\PaymentFailed;
use App\Events\Payments\PaymentRefunded;

/**
 * PaymentService - Payment processing orchestration
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Payment processing i gateway abstrakcija
 * - Životni ciklus plaćanja: pending → paid / failed / refunded / cancelled
 * - Webhooks kao obavezan deo arhitekture
 * - Integracija sa MoneyService
 * - Emituje evente: PaymentInitiated, PaymentPaid, PaymentFailed, PaymentRefunded
 * 
 * @package Modules\Payments\App\Services
 */
class PaymentService
{
    /**
     * MoneyService instance
     * 
     * @var MoneyService
     */
    protected MoneyService $moneyService;

    /**
     * PaymentService constructor
     * 
     * @param MoneyService $moneyService
     */
    public function __construct(MoneyService $moneyService)
    {
        $this->moneyService = $moneyService;
    }

    /**
     * Get gateway instance
     * 
     * @param string $gatewayName Gateway name
     * @return PaymentGatewayInterface
     */
    public function getGateway(string $gatewayName): PaymentGatewayInterface
    {
        // TODO: Implement gateway factory
        // This is a skeleton - no concrete implementation
        switch ($gatewayName) {
            case 'cash_on_delivery':
                return new \Modules\Payments\App\Gateways\CashOnDelivery();
            case 'stripe':
                return new \Modules\Payments\App\Gateways\StripeGateway(config('payments.stripe.api_key'));
            default:
                throw new \Exception("Gateway {$gatewayName} not found");
        }
    }

    /**
     * Process payment
     * 
     * @param int $orderId Order ID
     * @param string $gatewayName Gateway name
     * @param int $amount Amount in smallest unit
     * @param array $data Additional payment data
     * @return Payment Payment model instance
     */
    public function process(int $orderId, string $gatewayName, int $amount, array $data = []): Payment
    {
        $gateway = $this->getGateway($gatewayName);
        $result = $gateway->process($orderId, $amount, $data);

        // Create payment record
        $payment = Payment::create([
            'order_id' => $orderId,
            'gateway' => $gatewayName,
            'status' => Payment::STATUS_PENDING,
            'amount' => $amount,
            'currency' => $data['currency'] ?? config('app.currency', 'USD'),
            'transaction_id' => $result['transaction_id'] ?? null,
            'gateway_response' => $result,
            'metadata' => $data['metadata'] ?? [],
        ]);

        event(new PaymentInitiated($payment->id, $orderId, $gatewayName));

        return $payment;
    }

    /**
     * Handle webhook
     * 
     * @param string $gatewayName Gateway name
     * @param array $webhookData Webhook data
     * @return array Webhook response
     */
    public function handleWebhook(string $gatewayName, array $webhookData): array
    {
        // TODO: Implement webhook handling
        // This is a skeleton - no concrete implementation
        // Webhooks are mandatory for async payment processing
        
        $gateway = $this->getGateway($gatewayName);
        
        // Verify webhook signature
        // Process webhook event
        // Update payment status
        // Emit appropriate events

        return [
            'success' => true,
            'message' => 'Webhook processed',
        ];
    }

    /**
     * Mark payment as paid
     * 
     * @param int $paymentId Payment ID
     * @param int $orderId Order ID
     * @param array $data Additional data (transaction_id, gateway_response, etc.)
     * @return Payment
     */
    public function markAsPaid(int $paymentId, int $orderId, array $data = []): Payment
    {
        $payment = Payment::findOrFail($paymentId);
        $payment->updateStatus(Payment::STATUS_PAID, $data);

        event(new PaymentPaid($paymentId, $orderId));

        return $payment;
    }

    /**
     * Mark payment as failed
     * 
     * @param int $paymentId Payment ID
     * @param int $orderId Order ID
     * @param string $error Error message
     * @param array $data Additional data
     * @return Payment
     */
    public function markAsFailed(int $paymentId, int $orderId, string $error, array $data = []): Payment
    {
        $payment = Payment::findOrFail($paymentId);
        $payment->updateStatus(Payment::STATUS_FAILED, array_merge($data, ['error' => $error]));

        event(new PaymentFailed($paymentId, $orderId, $error));

        return $payment;
    }

    /**
     * Process refund
     * 
     * @param int $paymentId Payment ID
     * @param int $orderId Order ID
     * @param string $gatewayName Gateway name
     * @param string $transactionId Transaction ID
     * @param int|null $amount Amount to refund in smallest unit (optional, full refund if null)
     * @return Payment
     */
    public function refund(int $paymentId, int $orderId, string $gatewayName, string $transactionId, ?int $amount = null): Payment
    {
        $payment = Payment::findOrFail($paymentId);
        $gateway = $this->getGateway($gatewayName);
        $result = $gateway->refund($transactionId, $amount);

        if ($result['success']) {
            $refundAmount = $amount ?? $payment->amount;
            $payment->updateStatus(Payment::STATUS_REFUNDED, [
                'gateway_response' => array_merge($payment->gateway_response ?? [], $result),
            ]);

            event(new PaymentRefunded($paymentId, $orderId, $refundAmount));
        }

        return $payment;
    }
}
