<?php
namespace App;

use Core\Auth;

final class LoginController
{
    public function show(): void
    {
        if (Auth::check()) {
            header('Location: ' . url('/dashboard'));
            return;
        }
        view('auth/login', ['title' => t('auth.title')]);
    }

    public function login(): void
    {
        csrf_check();
        $username = (string)input('username', '');
        $password = (string)($_POST['password'] ?? '');
        $result = Auth::attempt($username, $password);
        if (!$result['ok']) {
            usleep(250000);
            $_SESSION['_old'] = ['username' => $username];
            flash('error', t('auth.invalid'));
            redirect('/login');
        }
        unset($_SESSION['_old']);
        flash('success', t('auth.welcome', ['name' => user_fullname()]));
        redirect('/dashboard');
    }

    public function logout(): void
    {
        csrf_check();
        Auth::logout();
        flash('success', t('auth.logged_out'));
        header('Location: ' . url('/login'));
    }
}