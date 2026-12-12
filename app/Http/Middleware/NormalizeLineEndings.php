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
     * Transform the given value.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return mixed
     */
    protected function transform($key, $value)
    {
        return is_string($value) ? preg_replace('/\r\n?/', "\n", $value) : $value;
    }
}
