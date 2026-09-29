<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function create()
    {
        return view('auth.signin');
    }

    public function registration(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        /* Новый пользователь получает роль «читатель» (ЛР7). */
        $validated['role_id'] = Role::where('slug', 'reader')->value('id');

        User::create($validated);

        return redirect()->route('login')
            ->with('success', 'Регистрация прошла успешно. Войдите в систему.');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials)) {
            return back()->withErrors([
                'email' => 'Неверный email или пароль.',
            ])->withInput($request->only('email'));
        }

        $request->session()->regenerate();

        $request->user()->createToken('web-token');

        return redirect()->route('home')
            ->with('success', 'Вы вошли в систему.');
    }

    public function logout(Request $request)
    {
        $request->user()?->tokens()->delete();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Вы вышли из системы.');
    }
}