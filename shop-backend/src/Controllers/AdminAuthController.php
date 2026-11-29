<?php
namespace App\Controllers;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AdminAuthController
{
    public function __construct(private PDO $pdo) {}

    // POST /admin/login
    public function login(Request $request, Response $response): Response
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        $data = json_decode($request->getBody()->getContents(), true) ?? [];
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        $stmt = $this->pdo->prepare("SELECT id, username, password_hash FROM admins WHERE username = :username");
        $stmt->execute([':username' => $username]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        // パスワード照合
        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            $response->getBody()->write(json_encode(['error' => 'IDまたはパスワードが違います'], JSON_UNESCAPED_UNICODE));
            return $response->withStatus(401)->withHeader('Content-Type', 'application/json');
        }

        // セッション固定攻撃対策としてIDを再生成
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];

        $response->getBody()->write(json_encode([
            'id' => $admin['id'],
            'username' => $admin['username']
        ], JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    }

    // POST /admin/logout
    public function logout(Request $request, Response $response): Response
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION = [];
        session_destroy();

        $response->getBody()->write(json_encode(['status' => 'logged_out']));
        return $response->withHeader('Content-Type', 'application/json');
    }

    // GET /admin/me （ブラウザリロード時のログイン状態確認用）
    public function me(Request $request, Response $response): Response
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (empty($_SESSION['admin_id'])) {
            return $response->withStatus(401);
        }

        $response->getBody()->write(json_encode([
            'id' => $_SESSION['admin_id'],
            'username' => $_SESSION['admin_username']
        ], JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    }
}
