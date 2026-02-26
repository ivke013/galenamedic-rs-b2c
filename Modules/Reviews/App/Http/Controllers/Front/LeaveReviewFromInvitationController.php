<?php

namespace Modules\Reviews\App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Reviews\App\Http\Requests\StoreReviewFromInvitationRequest;
use Modules\Reviews\App\Models\ReviewInvitation;
use Modules\Reviews\App\Services\ReviewService;

class LeaveReviewFromInvitationController extends Controller
{
    public function __construct(
        protected ReviewService $reviewService
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $token = $request->query('token');
        if (session('review_submit_success') && $token) {
            $invitation = $this->resolveInvitation($token);
        if (!$invitation) {
            return view('reviews::front.leave-from-invitation', [
                'invitation' => null,
                'product' => null,
                'store' => null,
                'token' => $token,
                'success_only' => true,
            ])->with('review_submit_success', __('reviews::reviews.submit_success'));
        }
        }

        $invitation = $this->resolveInvitation($token);
        if (!$invitation) {
            abort(404, __('reviews::invitation.link_expired', [], 'This link has expired or is invalid.'));
        }

        $invitation->load(['product', 'store']);

        return view('reviews::front.leave-from-invitation', [
            'invitation' => $invitation,
            'product' => $invitation->product,
            'store' => $invitation->store,
            'token' => $token,
        ]);
    }

    public function store(StoreReviewFromInvitationRequest $request): RedirectResponse
    {
        $invitation = $this->resolveInvitation($request->validated('invitation_token'));
        if (!$invitation) {
            return redirect()->route('reviews.leave-from-invitation')
                ->with('error', __('reviews::invitation.link_expired', [], 'This link has expired or is invalid.'));
        }

        $invitation->load(['product', 'store']);
        $store = $invitation->store;
        $product = $invitation->product;

        if (!$store || !$product) {
            return redirect()->back()->with('error', __('reviews::reviews.error_submit'));
        }

        $data = [
            'rating' => (int) $request->validated('rating'),
            'title' => $request->validated('title'),
            'body' => $request->validated('body'),
            'guest_name' => $invitation->email,
            'guest_email' => $invitation->email,
            'is_verified_purchase' => true,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];

        try {
            $this->reviewService->createReview($store, $product, null, $data);
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['rating' => $e->getMessage()])->withInput();
        }

        $invitation->update(['used_at' => now()]);

        return redirect()->route('reviews.leave-from-invitation', ['token' => $request->validated('invitation_token')])
            ->with('review_submit_success', __('reviews::reviews.submit_success'));
    }

    protected function resolveInvitation(?string $token): ?ReviewInvitation
    {
        if (empty($token)) {
            return null;
        }

        $hash = hash('sha256', $token);

        return ReviewInvitation::query()
            ->where('token_hash', $hash)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();
    }
}
