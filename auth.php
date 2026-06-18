<?php
session_start();

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function getCurrentUserID(): int
{
    return $_SESSION['user_id'] ?? 0;
}

function getCurrentUsername(): string
{
    return $_SESSION['username'] ?? '';
}

function logout(): void
{
    session_destroy();
    header('Location: login.php');
    exit;
}

function hashPassword(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}

function registerUser(string $username, string $password): void
{
    $pdo = getDb();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username');
    $stmt->execute([':username' => $username]);
    if ($stmt->fetch()) {
        throw new RuntimeException('Username already exists.');
    }
    
    $passwordHash = hashPassword($password);
    $stmt = $pdo->prepare('INSERT INTO users (username, password) VALUES (:username, :password)');
    $stmt->execute([':username' => $username, ':password' => $passwordHash]);
}

function loginUser(string $username, string $password): void
{
    $pdo = getDb();
    $stmt = $pdo->prepare('SELECT id, password FROM users WHERE username = :username');
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();
    
    if (!$user || !verifyPassword($password, $user['password'])) {
        throw new RuntimeException('Invalid username or password.');
    }
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $username;
}
