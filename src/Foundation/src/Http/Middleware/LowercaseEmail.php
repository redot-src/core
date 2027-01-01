<?php

namespace Redot\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LowercaseEmail
{
    /**
     * Lowercase the email submitted with the request, to match how emails are saved.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $email = $request->input('email');

        // The "email" input may carry a username on the magic link code screen, so leave other values as typed.
        if (is_string($email) && str_contains($email, '@') && ! $request->isMethodSafe()) {
            $request->merge(['email' => Str::lower($email)]);
        }

        return $next($request);
    }
}
