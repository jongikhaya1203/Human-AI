<?php
declare(strict_types=1);

namespace HumanAI\Core;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . View::e(self::token()) . '">';
    }

    public static function check(): void
    {
        if (!in_array(Request::method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }
        $sent = (string) Request::input('_csrf', '');
        if (!hash_equals(self::token(), $sent)) {
            Response::abort(419, 'CSRF token mismatch. Please refresh and try again.');
        }
    }
}
