<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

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

        $user = User::create($validated);

        /* ЛР7: новый пользователь получает роль «читатель». */
        $user->roles()->sync([Role::where('slug', 'reader')->value('id')]);

        /* ЛР3: собираем данные формы в json-ответ. */
        $payload = [
            'success' => true,
            'message' => 'Регистрация прошла успешно. Войдите в систему.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles()->pluck('slug')->all(),
            ],
        ];

        if ($request->expectsJson()) {
            return response()->json($payload, Response::HTTP_CREATED);
        }

        return redirect()->route('login')->with('success', $payload['message']);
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

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => 'Неверный email или пароль.',
            ]);
        }

        $request->session()->regenerate();

        /* ЛР6: присваиваем пользователю токен аутентификации Sanctum. */
        $token = $request->user()->createToken('web-token');

        /* Запоминаем именно этот токен, чтобы на выходе удалить его, а не все. */
        $request->session()->put('auth_token_id', $token->accessToken->getKey());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Вы вошли в систему.',
                'user' => [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                ],
                'token' => $token->plainTextToken,
            ]);
        }

        return redirect()->route('home')
            ->with('success', 'Вы вошли в систему.');
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user !== null) {
            /* Удаляем токен текущей сессии, а не все токены пользователя. */
            $tokenId = $request->session()->pull('auth_token_id');

            if ($tokenId) {
                $user->tokens()->whereKey($tokenId)->delete();
            } else {
                $current = $user->currentAccessToken();

                if ($current instanceof PersonalAccessToken) {
                    $current->delete();
                }
            }
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Вы вышли из системы.');
    }
}
