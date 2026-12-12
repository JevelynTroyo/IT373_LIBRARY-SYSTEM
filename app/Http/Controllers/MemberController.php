<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MemberController extends Controller
{
    public function index()
    {
        return view('members.index', ['members' => User::orderBy('name')->paginate(25)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'loan_limit' => ['required', 'integer', 'min:1', 'max:50'],
        ]);
        $data['password'] = Hash::make($data['password']);
        $member = User::create($data);
        $member->forceFill(['role' => 'user'])->save();
        AuditLog::record($request->user(), 'user.created', $member, ['role' => 'user']);

        return back()->with('success', 'Account created.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'loan_limit' => ['required', 'integer', 'min:1', 'max:50'],
        ]);
        if ($user->isAdmin()) {
            return back()->withErrors(['user' => 'The administrator account cannot be modified from user management.']);
        }
        $user->update($data);
        AuditLog::record($request->user(), 'user.updated', $user, ['role' => $user->role, 'loan_limit' => $user->loan_limit]);

        return back()->with('success', 'Account updated.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->isAdmin()) {
            return back()->withErrors(['user' => 'The administrator account cannot be deleted.']);
        }

        $user->delete();
        AuditLog::record($request->user(), 'user.deleted', $user);

        return back()->with('success', 'User deleted successfully.');
    }
}
