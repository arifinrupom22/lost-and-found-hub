<?php
/**
 * Auth endpoints: register, login and logout.
 */

declare(strict_types=1);

require_once __DIR__ . '/../app/lib/helpers.php';

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

if ($action === 'logout') {
    logout_user();
    flash('info', 'You have been logged out.');
    redirect('index.php');
}

if (is_post() === false) {
    json_response(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

if (csrf_verify($_POST['csrf_token'] ?? null) === false) {
    json_response(['ok' => false, 'message' => 'Your session expired. Please refresh the page and try again.'], 419);
}

$action = $_POST['action'] ?? '';

if ($action === 'register') {
    if (clerk_enabled()) {
        json_response(['ok' => false, 'message' => 'Student sign-up now uses Clerk. Please create your account from the sign-up page.'], 403);
    }

    $input = [
        'name'       => $_POST['name'] ?? '',
        'email'      => $_POST['email'] ?? '',
        'student_id' => $_POST['student_id'] ?? '',
        'password'   => $_POST['password'] ?? '',
    ];

    [$clean, $errors] = validate($input, [
        'name'       => 'required|min:3|max:80',
        'email'      => 'required|email|max:160',
        'student_id' => 'max:40',
    ]);

    $password = (string) $input['password'];
    if (mb_strlen($password) < 8) {
        $errors['password'] = 'Please use at least 8 characters for your password.';
    }

    if (isset($clean['email']) && Store::instance()->findUserByEmail($clean['email']) !== null) {
        $errors['email'] = 'An account already exists for that email address.';
    }

    if ($errors !== []) {
        json_response(['ok' => false, 'errors' => $errors, 'message' => 'Please fix the highlighted fields.'], 422);
    }

    $userId = Store::instance()->createUser(
        $clean['name'],
        $clean['email'],
        $password,
        $clean['student_id'] ?? ''
    );

    if ($userId === null) {
        json_response(['ok' => false, 'message' => 'The account could not be created. Please try again.'], 500);
    }

    login_user($userId);

    if (wants_json() === false) {
        flash('success', 'Welcome to the Hub, ' . $clean['name'] . '! Your account is ready.');
        redirect('browse.php');
    }

    json_response(['ok' => true, 'message' => 'Welcome to the Hub, ' . $clean['name'] . '!']);
}

if ($action === 'login') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $user = $email === '' ? null : Store::instance()->findUserByEmail($email);
    $admin = ($user === null && $email !== '') ? Store::instance()->findAdminByEmail($email) : null;

    if ($admin !== null && password_verify($password, (string) $admin['password_hash'])) {
        login_admin((int) $admin['id']);
        if (wants_json() === false) {
            flash('success', 'Welcome back, ' . $admin['name'] . '!');
            redirect('admin.php');
        }
        json_response(['ok' => true, 'message' => 'Welcome back, ' . $admin['name'] . '!', 'role' => 'Admin']);
    }

    if (clerk_enabled()) {
        json_response([
            'ok'      => false,
            'errors'  => ['email' => 'Student login now uses Clerk. Log in with your Student ID on the student login page.'],
            'message' => 'Student login now uses Clerk. Log in with your Student ID on the student login page.',
        ], 401);
    }

    if ($user === null || password_verify($password, (string) $user['password_hash']) === false) {
        json_response([
            'ok'      => false,
            'errors'  => ['email' => 'That email and password combination was not recognised.'],
            'message' => 'That email and password combination was not recognised.',
        ], 401);
    }

    login_user((int) $user['id']);

    if (wants_json() === false) {
        flash('success', 'Welcome back, ' . $user['name'] . '!');
        $next = (string) ($_POST['next'] ?? 'browse.php');
        redirect(safe_next($next));
    }

    json_response(['ok' => true, 'message' => 'Welcome back, ' . $user['name'] . '!']);
}

json_response(['ok' => false, 'message' => 'Unknown action.'], 400);
