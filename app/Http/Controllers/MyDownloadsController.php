<?php

namespace App\Http\Controllers;

use App\Models\OrderDownload;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyDownloadsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * List current user's download tokens (from paid orders).
     */
    public function index(Request $request): View
    {
        $downloads = OrderDownload::with(['order.latestPayment', 'orderItem', 'productDownloadableLink.product'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get()
            ->filter(function (OrderDownload $d) {
                return $d->canDownload() && $d->order && $d->order->relationLoaded('latestPayment') && $d->order->latestPayment && $d->order->latestPayment->status === 'paid';
            });

        $view = $request->routeIs('account.downloads.*') ? 'account.downloads.index' : 'my-downloads';

        return view($view, ['downloads' => $downloads]);
    }
}
