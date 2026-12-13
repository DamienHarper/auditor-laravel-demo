<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/**
 * Writes the line breaks of the input as "\n".
 *
 * Browsers submit the line breaks of a <textarea> as "\r\n" (HTML form submission rules), while the seeded data and
 * most text written by code use "\n": without this middleware, saving a form whose text is untouched would change the
 * text, and the audit trail would record a change that nobody made.
 */
class NormalizeLineEndings extends TransformsRequest
{
    /**
     * The attributes that are kept as submitted.
     *
     * @var list<string>
     */
    protected array $except = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Transform the given value.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return mixed
     */
    protected function transform($key, $value)
    {
        if (! is_string($value) || in_array($key, $this->except, true)) {
            return $value;
        }

        return preg_replace('/\r\n?/', "\n", $value);
    }
}
