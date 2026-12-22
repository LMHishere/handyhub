<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * The provider's Account page. The forms post to App\Http\Controllers\AccountController.
     */
    public function __invoke(): View
    {
        return view('provider.account');
    }
}
