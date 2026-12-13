<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class AdminStaffController extends Controller
{
    public function index(): View
    {
        $users = User::where('admin_status', false)->get();

        return view('admin.staff-list', compact('users'));
    }
}