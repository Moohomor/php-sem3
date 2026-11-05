<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * ЛР15: API-версия контроллера аутентификации.
 *
 * Отличия от веб-контроллера: вместо redirect/view всегда возвращается
 * response()->json(). Для входа выдаётся Sanctum-токен, который затем
 * передаётся в заголовке Authorization: Bearer <token>.
 */
class AuthController extends Controller
{
    /** Данные формы регистрации (для REST-клиента возвращаем описание полей). */
    public function create(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'fields' => ['name', 'email', 'password'],
            'message' => 'Отправьте POST-запрос на /api/signin для регистрации.',
        ]);
    }

    public function registration(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create($validated);

        /* ЛР7: новый пользователь получает роль «читатель». */
        $user->roles()->sync([Role::where('slug', 'reader')->value('id')]);

        return response()->json([
            'success' => true,
            'message' => 'Регистрация прошла успешно. Войдите в систему.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles()->pluck('slug')->all(),
            ],
        ], Response::HTTP_CREATED);
    }

    /** Данные формы входа. */
    public function showLogin(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'fields' => ['email', 'password'],
            'message' => 'Отправьте POST-запрос на /api/login для получения токена.',
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Неверный email или пароль.',
            ]);
        }

        /* ЛР15: REST-клиенту вместо сессии выдаётся токен Sanctum. */
        $token = $user->createToken('api-token');

        return response()->json([
            'success' => true,
            'message' => 'Вы вошли в систему.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token !== null) {
            $token->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Вы вышли из системы.',
        ]);
    }
}
