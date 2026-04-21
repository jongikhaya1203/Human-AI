<?php
declare(strict_types=1);

namespace HumanAI\Modules\Auth;

use HumanAI\Core\Auth;
use HumanAI\Core\Controller;
use HumanAI\Core\Database;
use HumanAI\Core\Request;

final class AuthController extends Controller
{
    public function showLogin(): string
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }
        return $this->view('auth/login', ['title' => 'Sign in']);
    }

    public function login(): void
    {
        $email = trim((string) Request::input('email', ''));
        $pass  = (string) Request::input('password', '');

        if ($email === '' || $pass === '') {
            $this->flash('danger', 'Email and password are required.');
            $this->redirect('/login');
        }
        if (!Auth::attempt($email, $pass)) {
            $this->flash('danger', 'Invalid credentials.');
            $this->redirect('/login');
        }
        $this->flash('success', 'Welcome back.');
        $user = Auth::user();
        $this->redirect($user && $user['role'] === 'admin' ? '/admin' : '/dashboard');
    }

    public function showRegister(): string
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }
        return $this->view('auth/register', ['title' => 'Create account']);
    }

    public function register(): void
    {
        $name  = trim((string) Request::input('name', ''));
        $email = trim((string) Request::input('email', ''));
        $pass  = (string) Request::input('password', '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
            $this->flash('danger', 'Provide a name, valid email, and password of 8+ characters.');
            $this->redirect('/register');
        }
        $existing = Database::one('SELECT id FROM users WHERE email = ?', [$email]);
        if ($existing) {
            $this->flash('danger', 'An account with that email already exists.');
            $this->redirect('/register');
        }
        $id = Database::insert(
            'INSERT INTO users (tenant_id, name, email, password_hash, role) VALUES (1, ?, ?, ?, "user")',
            [$name, $email, password_hash($pass, PASSWORD_BCRYPT)]
        );
        Auth::login($id);
        $this->flash('success', 'Account created. An admin can enable modules for you.');
        $this->redirect('/dashboard');
    }

    public function logout(): void
    {
        Auth::logout();
        $this->redirect('/login');
    }
}
