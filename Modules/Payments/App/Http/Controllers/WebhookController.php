<?php

namespace Modules\Payments\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Payments\App\Services\PaymentService;

/**
 * WebhookController - Webhook handling (Stripe, PayPal, itd.)
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Webhooks su obavezni za async payment processing
 * - Svaki gateway ima svoj webhook endpoint
 * 
 * @package Modules\Payments\App\Http\Controllers
 */
class WebhookController extends Controller
{
    /**
     * PaymentService instance
     * 
     * @var PaymentService
     */
    protected PaymentService $paymentService;

    /**
     * WebhookController constructor
     * 
     * @param PaymentService $paymentService
     */
    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Handle Stripe webhook
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function stripe(Request $request)
    {
        // TODO: Verify Stripe webhook signature
        $webhookData = $request->all();
        
        $result = $this->paymentService->handleWebhook('stripe', $webhookData);

        return response()->json($result);
    }

    /**
     * Handle PayPal webhook
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function paypal(Request $request)
    {
        // TODO: Verify PayPal webhook signature
        $webhookData = $request->all();
        
        $result = $this->paymentService->handleWebhook('paypal', $webhookData);

        return response()->json($result);
    }
}
