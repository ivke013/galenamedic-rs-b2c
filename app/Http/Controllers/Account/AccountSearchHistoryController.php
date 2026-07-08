<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\UserSearchHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountSearchHistoryController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
    }

    /**
     * Clear all search history for the authenticated user (soft delete).
     */
    public function destroy(Request $request): RedirectResponse|JsonResponse
    {
        UserSearchHistory::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('deleted_at')
            ->update(['deleted_at' => now()]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'status' => 'search-history-cleared']);
        }

        return back()->with('status', 'search-history-cleared');
    }
}
