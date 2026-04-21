<?php
declare(strict_types=1);

namespace HumanAI\Modules\Home;

use HumanAI\Core\Auth;
use HumanAI\Core\Controller;
use HumanAI\Core\License;

final class HomeController extends Controller
{
    public function landing(): string
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }
        return $this->view('home/landing', ['title' => 'Human AI']);
    }

    public function dashboard(): string
    {
        $user = Auth::user();
        $modules = License::userLicenses((int) $user['id']);
        return $this->view('home/dashboard', [
            'title'   => 'Dashboard',
            'modules' => $modules,
            'isAdmin' => $user['role'] === 'admin',
        ]);
    }
}
