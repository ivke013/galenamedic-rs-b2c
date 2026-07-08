<?php

namespace Modules\Orders\App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Orders\App\Mail\CreditMemoRefundMail;
use Modules\Orders\App\Models\CreditMemo;

class SendCreditMemoRefundEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public CreditMemo $creditMemo
    ) {}

    public function handle(): void
    {
        $creditMemo = $this->creditMemo->fresh(['order']);
        if (! $creditMemo) {
            return;
        }
        $email = $creditMemo->order?->getCustomerEmail();
        if (! $email) {
            return;
        }
        try {
            Mail::to($email)->send(new CreditMemoRefundMail($creditMemo, $creditMemo->comment));
        } catch (\Throwable $e) {
            Log::warning('Credit memo refund email could not be sent.', [
                'credit_memo_id' => $creditMemo->id,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
