<?php
declare(strict_types=1);

namespace Benuti\Controllers\Admin;

use Benuti\App;
use Benuti\Auth;
use Benuti\Csrf;
use Benuti\HttpError;
use Benuti\Session;

/**
 * Rutele panoului. Al treilea element este rolul minim: 'guest', 'user' (orice cont activ) sau 'admin'.
 * Rolul se verifică aici, pe server, pentru fiecare cerere; meniul doar ascunde ce nu este permis.
 */
final class Router
{
    private const ROUTES = [
        ['GET', '#^/admin/login$#', 'guest', [AuthPages::class, 'loginForm']],
        ['POST', '#^/admin/login$#', 'guest', [AuthPages::class, 'login']],
        ['POST', '#^/admin/logout$#', 'user', [AuthPages::class, 'logout']],
        ['GET', '#^/admin/forgot$#', 'guest', [AuthPages::class, 'forgotForm']],
        ['POST', '#^/admin/forgot$#', 'guest', [AuthPages::class, 'forgot']],
        ['GET', '#^/admin/reset$#', 'guest', [AuthPages::class, 'resetForm']],
        ['POST', '#^/admin/reset$#', 'guest', [AuthPages::class, 'reset']],
        ['GET', '#^/admin/account$#', 'user', [AuthPages::class, 'account']],
        ['POST', '#^/admin/account$#', 'user', [AuthPages::class, 'accountSave']],

        ['GET', '#^/admin/?$#', 'user', [Crm::class, 'dashboard']],
        ['GET', '#^/admin/requests$#', 'user', [Crm::class, 'index']],
        ['GET', '#^/admin/requests/export$#', 'user', [Crm::class, 'export']],
        ['GET', '#^/admin/requests/new$#', 'user', [Crm::class, 'createForm']],
        ['POST', '#^/admin/requests/new$#', 'user', [Crm::class, 'create']],
        ['GET', '#^/admin/requests/(\d+)$#', 'user', [Crm::class, 'show']],
        ['GET', '#^/admin/requests/(\d+)/edit$#', 'user', [Crm::class, 'editForm']],
        ['POST', '#^/admin/requests/(\d+)/edit$#', 'user', [Crm::class, 'edit']],
        ['POST', '#^/admin/requests/(\d+)/status$#', 'user', [Crm::class, 'status']],
        ['POST', '#^/admin/requests/(\d+)/manage$#', 'user', [Crm::class, 'manage']],
        ['POST', '#^/admin/requests/(\d+)/note$#', 'user', [Crm::class, 'note']],
        ['POST', '#^/admin/requests/(\d+)/email/(\d+)$#', 'user', [Crm::class, 'resend']],
        ['POST', '#^/admin/requests/(\d+)/delete$#', 'admin', [Crm::class, 'delete']],

        ['GET', '#^/admin/content$#', 'admin', [Site::class, 'contentIndex']],
        ['GET', '#^/admin/content/([a-z]+)$#', 'admin', [Site::class, 'contentForm']],
        ['POST', '#^/admin/content/([a-z]+)$#', 'admin', [Site::class, 'contentSave']],
        ['GET', '#^/admin/settings$#', 'admin', [Site::class, 'company']],
        ['POST', '#^/admin/settings$#', 'admin', [Site::class, 'companySave']],
        ['GET', '#^/admin/settings/brand$#', 'admin', [Site::class, 'brand']],
        ['POST', '#^/admin/settings/brand$#', 'admin', [Site::class, 'brandSave']],
        ['GET', '#^/admin/settings/mail$#', 'admin', [Site::class, 'mail']],
        ['POST', '#^/admin/settings/mail$#', 'admin', [Site::class, 'mailSave']],
        ['POST', '#^/admin/settings/mail/test$#', 'admin', [Site::class, 'mailTest']],

        ['GET', '#^/admin/certs$#', 'admin', [CertsAdmin::class, 'index']],
        ['GET', '#^/admin/certs/new$#', 'admin', [CertsAdmin::class, 'form']],
        ['POST', '#^/admin/certs/new$#', 'admin', [CertsAdmin::class, 'save']],
        ['GET', '#^/admin/certs/(\d+)$#', 'admin', [CertsAdmin::class, 'form']],
        ['POST', '#^/admin/certs/(\d+)$#', 'admin', [CertsAdmin::class, 'save']],
        ['POST', '#^/admin/certs/(\d+)/publish$#', 'admin', [CertsAdmin::class, 'publish']],
        ['POST', '#^/admin/certs/(\d+)/delete$#', 'admin', [CertsAdmin::class, 'delete']],
        ['GET', '#^/admin/certs/(\d+)/file/(private|public)$#', 'admin', [CertsAdmin::class, 'file']],

        ['GET', '#^/admin/users$#', 'admin', [Users::class, 'index']],
        ['GET', '#^/admin/users/new$#', 'admin', [Users::class, 'form']],
        ['POST', '#^/admin/users/new$#', 'admin', [Users::class, 'save']],
        ['GET', '#^/admin/users/(\d+)$#', 'admin', [Users::class, 'form']],
        ['POST', '#^/admin/users/(\d+)$#', 'admin', [Users::class, 'save']],

        ['GET', '#^/admin/audit$#', 'admin', [System::class, 'audit']],
        ['GET', '#^/admin/system$#', 'admin', [System::class, 'index']],
        ['POST', '#^/admin/system/maintenance$#', 'admin', [System::class, 'maintenance']],
        ['POST', '#^/admin/system/backup$#', 'admin', [System::class, 'backup']],
        ['GET', '#^/admin/system/backup/([A-Za-z0-9._\-]+)$#', 'admin', [System::class, 'backupDownload']],
        ['POST', '#^/admin/system/backup/([A-Za-z0-9._\-]+)/delete$#', 'admin', [System::class, 'backupDelete']],
        ['POST', '#^/admin/system/update$#', 'admin', [System::class, 'updateUpload']],
        ['POST', '#^/admin/system/update/apply$#', 'admin', [System::class, 'updateApply']],
        ['POST', '#^/admin/system/update/cancel$#', 'admin', [System::class, 'updateCancel']],
        ['GET', '#^/admin/system/update/finish$#', 'admin', [System::class, 'updateFinish']],
    ];

    public static function dispatch(string $path): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store, private');
        Session::start();
        $method = App::method() === 'HEAD' ? 'GET' : App::method();
        $pathMatched = false;
        foreach (self::ROUTES as [$m, $pattern, $role, $handler]) {
            if (!preg_match($pattern, $path, $args)) {
                continue;
            }
            $pathMatched = true;
            if ($m !== $method) {
                continue;
            }
            if ($role === 'user') {
                Auth::requireLogin();
            } elseif ($role === 'admin') {
                Auth::requireAdmin();
            }
            if ($method === 'POST') {
                try {
                    Csrf::check();
                } catch (HttpError) {
                    Session::flash('err', 'Sesiunea a expirat sau formularul a fost deschis prea demult. Încercați din nou.');
                    App::redirect(url(Auth::user() ? ltrim($path, '/') : 'admin/login'));
                }
            }
            array_shift($args);
            $handler(...array_map(static fn ($a) => ctype_digit($a) ? (int) $a : $a, $args));
            return;
        }
        if (!Auth::user()) {
            App::redirect(url('admin/login'));
        }
        throw new HttpError($pathMatched ? 405 : 404);
    }
}
