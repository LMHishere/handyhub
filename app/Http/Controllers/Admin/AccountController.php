<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * The admin's Account page, mainly to change the starting password. The forms post to App\Http\Controllers\AccountController.
     */
    public function __invoke(): View
    {
        return view('admin.account');
    }
}
