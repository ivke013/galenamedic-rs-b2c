<?php

namespace Modules\Catalog\App\Listeners;

use Illuminate\Support\Facades\Mail;
use Modules\Catalog\App\Events\ProductQuestionSubmitted;

class NotifyNewProductQuestion
{
    public function handle(ProductQuestionSubmitted $event): void
    {
        $email = config('catalog.qa.notify_email');
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $question = $event->question;
        $question->load(['product', 'store']);
        $productName = $question->product?->getName() ?? '#' . $question->product_id;
        $storeName = $question->store?->name ?? '#' . $question->store_id;
        $asker = $question->user_id
            ? ($question->user?->name ?? $question->user?->email ?? 'User #' . $question->user_id)
            : ($question->guest_name . ' (' . $question->guest_email . ')');

        $subject = __('catalog::catalog.product_questions') . ': ' . $productName;
        $body = "New product question:\n\n"
            . "Product: {$productName}\n"
            . "Store: {$storeName}\n"
            . "Asked by: {$asker}\n"
            . "Question: " . strip_tags($question->question_text) . "\n\n"
            . "Answer at: " . url('admin/catalog/questions') . "\n";

        Mail::raw($body, function ($message) use ($email, $subject) {
            $message->to($email)->subject($subject);
        });
    }
}
