<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tylko do pracy lokalnej: loguje każde żądanie jako użytkownika testowego.
 * NIE MOŻE działać na produkcji. Zabezpieczają to dwa warunki w handle().
 */
class AutoLoginInLocal
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('local') && config('app.debug') && ! Auth::check()) {
            $user = User::firstOrCreate(
                ['email' => 'dev@dead-zone.test'],
                ['name' => 'Dev', 'password' => Hash::make(Str::random(40))],
            );

            Auth::login($user);
        }

        return $next($request);
    }
}
