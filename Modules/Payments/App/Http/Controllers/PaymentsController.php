<?php

namespace Modules\Payments\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Payments\App\Services\PaymentService;

/**
 * PaymentController - Payment operations
 * 
 * @package Modules\Payments\App\Http\Controllers
 */
class PaymentsController extends Controller
{
    /**
     * PaymentService instance
     * 
     * @var PaymentService
     */
    protected PaymentService $paymentService;

    /**
     * PaymentsController constructor
     * 
     * @param PaymentService $paymentService
     */
    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Process payment
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function process(Request $request)
    {
        $request->validate([
            'order_id' => 'required|integer',
            'gateway' => 'required|string',
            'amount' => 'required|integer',
        ]);

        $result = $this->paymentService->process(
            $request->order_id,
            $request->gateway,
            $request->amount,
            $request->except(['order_id', 'gateway', 'amount'])
        );

        return response()->json($result);
    }

    /**
     * Refund payment
     * 
     * @param Request $request
     * @param int $paymentId Payment ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function refund(Request $request, int $paymentId)
    {
        $request->validate([
            'order_id' => 'required|integer',
            'gateway' => 'required|string',
            'transaction_id' => 'required|string',
            'amount' => 'nullable|integer',
        ]);

        $result = $this->paymentService->refund(
            $paymentId,
            $request->order_id,
            $request->gateway,
            $request->transaction_id,
            $request->input('amount')
        );

        return response()->json($result);
    }
}
