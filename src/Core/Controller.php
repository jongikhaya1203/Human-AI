<?php
declare(strict_types=1);

namespace HumanAI\Core;

abstract class Controller
{
    protected function view(string $view, array $data = []): string
    {
        return View::layout($view, $data);
    }

    protected function redirect(string $path): void
    {
        Response::redirect(App::url($path));
    }

    protected function back(): void
    {
        Response::redirectBack(App::url('/'));
    }

    protected function flash(string $type, string $message): void
    {
        Flash::set($type, $message);
    }
}
