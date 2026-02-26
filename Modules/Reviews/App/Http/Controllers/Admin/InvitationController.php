<?php

namespace Modules\Reviews\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Reviews\App\Jobs\SendReviewInvitationEmail;
use Modules\Reviews\App\Models\ReviewInvitation;
use Modules\Store\App\Models\Store;

class InvitationController extends Controller
{
    public function index(Request $request): View
    {
        $query = ReviewInvitation::query()->with(['store', 'order', 'product']);

        if ($request->filled('store_id')) {
            $query->where('store_id', (int) $request->store_id);
        }

        $status = $request->input('status', 'all');
        if ($status === 'sent') {
            $query->whereNotNull('sent_at')->whereNull('used_at')->where('expires_at', '>', now());
        } elseif ($status === 'used') {
            $query->whereNotNull('used_at');
        } elseif ($status === 'expired') {
            $query->where(function ($q) {
                $q->where('expires_at', '<', now())->orWhereNotNull('used_at');
            });
        } elseif ($status === 'pending') {
            $query->whereNull('sent_at')->whereNull('used_at')->where('expires_at', '>', now());
        }

        $perPage = (int) $request->input('per_page', 15);
        $invitations = $query->orderByDesc('created_at')->paginate($perPage)->withQueryString();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('reviews::admin.invitations.index', [
            'invitations' => $invitations,
            'stores' => $stores,
            'filters' => [
                'store_id' => $request->store_id,
                'status' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function resend(Request $request, ReviewInvitation $invitation): RedirectResponse
    {
        if ($invitation->used_at !== null) {
            return redirect()->back()->with('error', __('reviews::invitation.cannot_resend_used', [], 'Cannot resend: invitation already used.'));
        }
        if ($invitation->resend_count >= 1) {
            return redirect()->back()->with('error', __('reviews::invitation.resend_limit', [], 'Resend allowed only once.'));
        }

        $invitation->increment('resend_count');
        $invitation->update(['sent_at' => null]);

        SendReviewInvitationEmail::dispatch($invitation->fresh());

        return redirect()->back()->with('success', __('reviews::invitation.resend_success', [], 'Invitation email has been queued for resend.'));
    }
}
