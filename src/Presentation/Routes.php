<?php

declare(strict_types=1);

namespace App\Presentation;

use App\Domain\User\Role;
use App\Infrastructure\Container;
use App\Infrastructure\Http\Router;
use App\Presentation\Controller\AuthController;
use App\Presentation\Controller\CategoryController;
use App\Presentation\Controller\CustomerController;
use App\Presentation\Controller\DashboardController;
use App\Presentation\Controller\InstallController;
use App\Presentation\Controller\InvoiceController;
use App\Presentation\Controller\PosController;
use App\Presentation\Controller\ProductController;
use App\Presentation\Controller\ReportController;
use App\Presentation\Controller\SaleController;
use App\Presentation\Controller\SettingsController;
use App\Presentation\Controller\UserController;
use App\Presentation\View\View;

/**
 * La liste de toutes les pages de l'application, avec leur niveau d'accès :
 * Router::PUBLIC = tout le monde, Router::AUTH = utilisateur connecté, Role::Manager = gérant.
 */
final class Routes
{
    public static function build(Container $c, View $view): Router
    {
        $r = new Router();

        $install = new InstallController($c, $view);
        $r->get('/install', $install->show(...), Router::PUBLIC);
        $r->post('/install', $install->install(...), Router::PUBLIC);

        $auth = new AuthController($c, $view);
        $r->get('/login', $auth->showLogin(...), Router::PUBLIC);
        $r->post('/login', $auth->login(...), Router::PUBLIC);
        $r->post('/logout', $auth->logout(...));

        $dashboard = new DashboardController($c, $view);
        $r->get('/', $dashboard->index(...));
        $r->get('/about', $dashboard->about(...));

        $pos = new PosController($c, $view);
        $r->get('/pos', $pos->index(...));
        $r->get('/pos/products', $pos->products(...));
        $r->get('/pos/customers', $pos->customers(...));
        $r->post('/pos/checkout', $pos->checkout(...));

        $sales = new SaleController($c, $view);
        $r->get('/sales', $sales->index(...));
        $r->get('/sales/{id}', $sales->show(...));
        $r->get('/sales/{id}/ticket', $sales->ticket(...));
        $r->post('/sales/{id}/void', $sales->void(...), Role::Manager);

        $invoices = new InvoiceController($c, $view);
        $r->get('/invoices', $invoices->index(...));
        $r->get('/sales/{id}/invoice', $invoices->create(...));
        $r->post('/sales/{id}/invoice', $invoices->store(...));
        $r->get('/invoices/{id}', $invoices->show(...));

        $products = new ProductController($c, $view);
        $r->get('/products', $products->index(...));
        $r->get('/products/new', $products->create(...), Role::Manager);
        $r->post('/products/new', $products->store(...), Role::Manager);
        $r->get('/products/{id}', $products->edit(...), Role::Manager);
        $r->post('/products/{id}', $products->update(...), Role::Manager);
        $r->post('/products/{id}/restock', $products->restock(...), Role::Manager);

        $categories = new CategoryController($c, $view);
        $r->get('/categories', $categories->index(...), Role::Manager);
        $r->post('/categories', $categories->store(...), Role::Manager);
        $r->get('/categories/{id}', $categories->edit(...), Role::Manager);
        $r->post('/categories/{id}', $categories->update(...), Role::Manager);
        $r->post('/categories/{id}/delete', $categories->delete(...), Role::Manager);

        $customers = new CustomerController($c, $view);
        $r->get('/customers', $customers->index(...));
        $r->get('/customers/new', $customers->create(...));
        $r->post('/customers/new', $customers->store(...));
        $r->get('/customers/{id}', $customers->show(...));
        $r->get('/customers/{id}/edit', $customers->edit(...));
        $r->post('/customers/{id}', $customers->update(...));

        $reports = new ReportController($c, $view);
        $r->get('/reports', $reports->period(...), Role::Manager);
        $r->get('/reports/export', $reports->export(...), Role::Manager);
        $r->get('/reports/closing', $reports->closing(...), Role::Manager);
        $r->get('/reports/audit', $reports->audit(...), Role::Manager);

        $users = new UserController($c, $view);
        $r->get('/users', $users->index(...), Role::Manager);
        $r->post('/users', $users->store(...), Role::Manager);
        $r->post('/users/{id}/toggle', $users->toggle(...), Role::Manager);
        $r->get('/account/password', $users->passwordForm(...));
        $r->post('/account/password', $users->changePassword(...));

        $settings = new SettingsController($c, $view);
        $r->get('/settings', $settings->show(...), Role::Manager);
        $r->post('/settings', $settings->save(...), Role::Manager);
        $r->post('/settings/logo/delete', $settings->deleteLogo(...), Role::Manager);
        $r->get('/company-logo', $settings->logo(...), Router::PUBLIC);

        return $r;
    }
}
