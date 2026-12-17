<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        return view('dispatch.staff.index', ['staff' => User::query()->orderByRaw("CASE role WHEN 'admin' THEN 0 WHEN 'dispatcher' THEN 1 ELSE 2 END")->orderBy('name')->paginate(25)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'dispatcher'])],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        unset($data['password_confirmation']);
        User::create($data);
        return back()->with('status', 'Staff account created. Share its credentials securely.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'dispatcher'])],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);
        if ($user->isAdmin() && $data['role'] !== 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['role' => 'You cannot remove the last administrator.']);
        }
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->role = $data['role'];
        if (filled($data['password'] ?? null)) $user->password = $data['password'];
        $user->save();
        return back()->with('status', 'Staff account updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) return back()->withErrors(['staff' => 'You cannot delete your own signed-in account.']);
        if ($user->isAdmin() && User::where('role', 'admin')->count() <= 1) return back()->withErrors(['staff' => 'You cannot delete the last administrator.']);
        $user->delete();
        return back()->with('status', 'Staff account deleted.');
    }
}
