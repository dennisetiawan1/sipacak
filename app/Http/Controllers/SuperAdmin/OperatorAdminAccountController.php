<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class OperatorAdminAccountController extends Controller
{
    public function index()
    {
        $accounts = User::query()->where('role', 'operator_admin')->latest()->paginate(20);
        return view('super-admin.operator-admin.index', compact('accounts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)],
        ]);

        User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'operator_admin',
            'onboarding_required' => false,
            'must_change_password' => false,
        ]);

        return redirect()->route('super-admin.operator-admin.index')->with('status', 'Akun Operator Admin berhasil dibuat.');
    }
}
