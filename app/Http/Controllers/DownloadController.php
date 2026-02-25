<?php

namespace App\Http\Controllers;

use App\Models\OrderDownload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadController extends Controller
{
    /**
     * Secure download by token. Checks: order paid, user owns purchase, expiry, limit.
     */
    public function download(Request $request, string $token)
    {
        $orderDownload = OrderDownload::with(['order', 'orderItem', 'productDownloadableLink.product'])
            ->where('token', $token)
            ->first();

        if (!$orderDownload) {
            abort(404, 'Download link not found');
        }

        $order = $orderDownload->order;
        if (!$order) {
            abort(404, 'Order not found');
        }

        $payment = $order->latestPayment;
        if (!$payment || $payment->status !== 'paid') {
            abort(403, 'Download is available after payment is completed');
        }

        $product = $orderDownload->productDownloadableLink->product ?? null;
        if ($product && $product->download_requires_login) {
            if (!auth()->check()) {
                return redirect()->guest(route('login'))->with('url.intended', $request->fullUrl());
            }
            $customerId = $order->customer['id'] ?? null;
            if ($customerId && (int) $customerId !== (int) auth()->id()) {
                abort(403, 'You do not have access to this download');
            }
        }

        if (!$orderDownload->canDownload()) {
            if ($orderDownload->isExpired()) {
                abort(403, 'This download link has expired');
            }
            if ($orderDownload->isLimitReached()) {
                abort(403, 'Download limit reached');
            }
            abort(403, 'Download not available');
        }

        $link = $orderDownload->productDownloadableLink;
        $orderDownload->increment('download_count');

        if ($link->isFile()) {
            $path = $link->file_path;
            if (!$path || !Storage::disk('local')->exists($path)) {
                abort(404, 'File not found');
            }
            $filename = $link->getDisplayLabel() ?: pathinfo($path, PATHINFO_BASENAME) ?: 'download';
            $ext = pathinfo($path, PATHINFO_EXTENSION);
            if ($ext && !str_contains($filename, '.')) {
                $filename .= '.' . $ext;
            }
            return Storage::disk('local')->download($path, $filename);
        }

        return redirect()->away($link->file_path);
    }
}
