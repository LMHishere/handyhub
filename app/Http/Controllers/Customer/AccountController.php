<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * The customer's Account page. The forms post to App\Http\Controllers\AccountController.
     */
    public function __invoke(): View
    {
        return view('customer.account');
    }
}
