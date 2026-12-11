<?php
declare(strict_types=1);

namespace Benuti\Controllers\Admin;

use Benuti\App;
use Benuti\Auth;
use Benuti\Session;
use Benuti\View;

/** Utilitare comune controlerelor din panou. */
abstract class Base
{
    protected static function view(string $view, array $data, string $title, string $section): void
    {
        echo View::render('admin/' . $view, $data, 'admin/layout', [
            'title' => $title, 'section' => $section, 'user' => Auth::user(), 'flashes' => Session::takeFlashes(),
        ]);
    }

    protected static function post(string $key, int $max = 500): string
    {
        $v = $_POST[$key] ?? '';
        return is_string($v) ? mb_substr(trim(str_replace("\0", '', $v)), 0, $max) : '';
    }

    protected static function go(string $path, ?string $ok = null, ?string $error = null): never
    {
        if ($ok !== null) {
            Session::flash('ok', $ok);
        }
        if ($error !== null) {
            Session::flash('err', $error);
        }
        App::redirect(url($path));
    }

    protected static function dateOrNull(string $v): ?string
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v ? $v : null;
    }
}
