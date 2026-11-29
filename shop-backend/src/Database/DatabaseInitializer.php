<?php
namespace App\Database;

use PDO;

class DatabaseInitializer
{
    public function __construct(private PDO $pdo) {}

    public function initialize(): void
    {
        // SQLiteのロック対策（WALモード有効化）
        $this->pdo->exec('PRAGMA journal_mode = WAL;');
        $this->pdo->exec('PRAGMA busy_timeout = 5000;');

        // 1. 商品テーブルの作成（存在しない場合のみ）
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                price INTEGER NOT NULL,
                stock INTEGER DEFAULT 0
            )
        ");

        // ★後から追加したカラム（image_path）がなければ自動追加する
        $this->addColumnIfNotExists('products', 'image_path', 'TEXT');

        // 2. 管理者テーブルの作成（存在しない場合のみ）
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS admins (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password_hash TEXT NOT NULL
            )
        ");

        // 3. 管理者が1人も登録されていなければ、初期アカウントを自動作成
        $count = (int)$this->pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
        if ($count === 0) {
            $stmt = $this->pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (:username, :hash)");
            $stmt->execute([
                ':username' => 'admin',
                ':hash'     => password_hash('password123', PASSWORD_DEFAULT),
            ]);
        }

        // 4. 利用者（顧客）テーブルの作成（注文時に自動登録・更新される）
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT UNIQUE NOT NULL,
                postal_code TEXT NOT NULL,
                address TEXT NOT NULL,
                created_at TEXT NOT NULL
            )
        ");

        // 5. 注文テーブル（ヘッダ）の作成（user_id で users テーブルと紐づく）
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                total_price INTEGER NOT NULL,
                status TEXT NOT NULL DEFAULT 'pending', -- pending:未発送, shipped:発送済, cancelled:キャンセル
                created_at TEXT NOT NULL
            )
        ");

        // 6. 注文明細テーブルの作成
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS order_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER NOT NULL,
                product_id INTEGER NOT NULL,
                product_name TEXT NOT NULL,
                price INTEGER NOT NULL,
                quantity INTEGER NOT NULL
            )
        ");

        // ★テスト用サンプルデータ（users と orders の両方に投入）
        $userCount = (int)$this->pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($userCount === 0) {
            $this->pdo->exec("
                INSERT INTO users (name, email, postal_code, address, created_at)
                VALUES ('土佐 太郎', 'tosa@example.com', '781-1100', '高知県土佐市高岡町1-2-3', datetime('now', 'localtime'))
            ");
            $lastUserId = $this->pdo->lastInsertId();

            $this->pdo->exec("
                INSERT INTO orders (user_id, total_price, status, created_at)
                VALUES ({$lastUserId}, 4300, 'pending', datetime('now', 'localtime'))
            ");
            $lastOrderId = $this->pdo->lastInsertId();

            $this->pdo->exec("
                INSERT INTO order_items (order_id, product_id, product_name, price, quantity)
                VALUES ({$lastOrderId}, 1, 'テスト商品A', 1500, 1), ({$lastOrderId}, 2, 'テスト商品B', 2800, 1)
            ");
        }

    }

    /**
     * 指定したテーブルにカラムが存在しない場合のみ ALTER TABLE を実行するヘルパー
     */
    private function addColumnIfNotExists(string $table, string $column, string $definition): void
    {
        $stmt = $this->pdo->query("PRAGMA table_info({$table})");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 1); // カラム名の一覧を取得

        if (!in_array($column, $columns, true)) {
            $this->pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
        }
    }
}
