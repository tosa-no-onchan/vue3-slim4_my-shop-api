<?php
namespace App\Models;

use PDO;

class CustomerModel
{
    public function __construct(private PDO $pdo) {}

    /**
     * 注文履歴から顧客ごとの一覧と購入実績を集計して取得する
     * （キャンセルされた注文は累計金額・回数から除外）
     */
    public function findAllWithStats(): array
    {
        $sql = "
            SELECT 
                u.id,
                u.name AS customer_name,
                u.email AS customer_email,
                u.postal_code,
                u.address,
                u.created_at,
                COUNT(CASE WHEN o.status != 'cancelled' THEN 1 END) AS order_count,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN o.total_price ELSE 0 END), 0) AS total_spent,
                MAX(o.created_at) AS last_order_date
            FROM users u
            LEFT JOIN orders o ON u.id = o.user_id
            GROUP BY u.id
            ORDER BY u.id DESC
        ";

        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findAllWithStats_old(): array
    {
        $sql = "
            SELECT 
                customer_email,
                MAX(customer_name) AS customer_name,
                MAX(postal_code) AS postal_code,
                MAX(address) AS address,
                COUNT(CASE WHEN status != 'cancelled' THEN 1 END) AS order_count,
                COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total_price ELSE 0 END), 0) AS total_spent,
                MAX(created_at) AS last_order_date
            FROM orders
            GROUP BY customer_email
            ORDER BY last_order_date DESC
        ";

        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

