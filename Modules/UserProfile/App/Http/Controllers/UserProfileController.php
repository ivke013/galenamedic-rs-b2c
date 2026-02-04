<?php

namespace Modules\UserProfile\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class UserProfileController extends Controller
{
    /**
     * Prikaz pregleda profila ulogovanog korisnika.
     */
    public function overview(): View
    {
        return view('userprofile::overview', ['user' => Auth::user()]);
    }
}
