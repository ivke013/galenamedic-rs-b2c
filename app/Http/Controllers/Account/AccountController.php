<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Orders\App\Models\Order;
use Modules\Customer\App\Models\Customer;
use Modules\Customer\App\Services\CustomerService;
use App\Models\OrderDownload;

class AccountController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $customer = null;
        if (class_exists(CustomerService::class)) {
            try {
                $customer = app(CustomerService::class)->findOrCreateFromUser($user);
            } catch (\Throwable $e) {
                // No customer linked yet
            }
        } elseif (Customer::where('user_id', $user->id)->exists()) {
            $customer = Customer::where('user_id', $user->id)->first();
        }

        $recentOrders = Order::query()
            ->where(function ($q) use ($user) {
                $q->where('customer->email', $user->email)
                    ->orWhereHas('linkedCustomer', fn ($q) => $q->where('user_id', $user->id));
            })
            ->with(['items'])
            ->orderByDesc('placed_at')
            ->limit(5)
            ->get();

        $downloadsCount = OrderDownload::where('user_id', $user->id)->count();

        return view('account.dashboard', [
            'user' => $user,
            'customer' => $customer,
            'recentOrders' => $recentOrders,
            'downloadsCount' => $downloadsCount,
        ]);
    }
}
