<?php
namespace App\Models;

use PDO;

class OrderModel
{
    public function __construct(private PDO $pdo) {}

    /**
     * 注文一覧と、各注文に紐づく商品明細をまとめて取得する
     */
    public function findAllWithItems(): array
    {
        // ★orders と users を JOIN して顧客情報も一緒に取得
        $sql = "
            SELECT 
                o.id,
                o.user_id,
                o.total_price,
                o.status,
                o.created_at,
                u.name AS customer_name,
                u.email AS customer_email,
                u.postal_code,
                u.address
            FROM orders o
            JOIN users u ON o.user_id = u.id
            ORDER BY o.id DESC
        ";
        $stmt = $this->pdo->query($sql);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($orders)) {
            return [];
        }

        $itemStmt = $this->pdo->query("SELECT * FROM order_items ORDER BY id ASC");
        $allItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

        $itemsByOrderId = [];
        foreach ($allItems as $item) {
            $itemsByOrderId[$item['order_id']][] = $item;
        }

        foreach ($orders as &$order) {
            $order['items'] = $itemsByOrderId[$order['id']] ?? [];
        }

        return $orders;
    }

    /**
     * 注文確定処理（トランザクション内で顧客登録・注文保存・在庫減算を一括実行）
     * @return int 発行された注文ID
     */
    public function createOrderWithTransaction(array $customer, array $cartItems): int
    {
        $this->pdo->beginTransaction();

        try {
            // 1. 顧客情報の登録 or 更新（メールアドレスをキーにする）
            $stmtUser = $this->pdo->prepare("SELECT id FROM users WHERE email = :email");
            $stmtUser->execute([':email' => $customer['email']]);
            $existingUser = $stmtUser->fetch(PDO::FETCH_ASSOC);

            if ($existingUser) {
                $userId = (int)$existingUser['id'];
                $updUser = $this->pdo->prepare("
                    UPDATE users SET name = :name, postal_code = :postal_code, address = :address 
                    WHERE id = :id
                ");
                $updUser->execute([
                    ':name'        => $customer['name'],
                    ':postal_code' => $customer['postal_code'],
                    ':address'     => $customer['address'],
                    ':id'          => $userId,
                ]);
            } else {
                $insUser = $this->pdo->prepare("
                    INSERT INTO users (name, email, postal_code, address, created_at)
                    VALUES (:name, :email, :postal_code, :address, datetime('now', 'localtime'))
                ");
                $insUser->execute([
                    ':name'        => $customer['name'],
                    ':email'       => $customer['email'],
                    ':postal_code' => $customer['postal_code'],
                    ':address'     => $customer['address'],
                ]);
                $userId = (int)$this->pdo->lastInsertId();
            }

            // 2. カート内の各商品の「最新価格」と「現在在庫」をDBから取得して検証
            $totalPrice = 0;
            $verifiedItems = [];

            $stmtProd = $this->pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = :id");
            $stmtStock = $this->pdo->prepare("
                UPDATE products SET stock = stock - :qty 
                WHERE id = :id AND stock >= :qty
            ");

            foreach ($cartItems as $item) {
                $productId = (int)$item['id'];
                $qty = (int)$item['quantity'];
                if ($qty <= 0) {
                    throw new \InvalidArgumentException('数量が不正です');
                }

                $stmtProd->execute([':id' => $productId]);
                $product = $stmtProd->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    throw new \InvalidArgumentException("商品(ID:{$productId})が見つかりません");
                }
                if ((int)$product['stock'] < $qty) {
                    throw new \InvalidArgumentException("「{$product['name']}」の在庫が不足しています（残り {$product['stock']} 点）");
                }

                // 在庫を減算（stock >= qty の条件付きでマイナス在庫を厳密に防止）
                $stmtStock->execute([':qty' => $qty, ':id' => $productId]);
                if ($stmtStock->rowCount() === 0) {
                    throw new \InvalidArgumentException("「{$product['name']}」の在庫確保に失敗しました");
                }

                $price = (int)$product['price'];
                $totalPrice += $price * $qty;

                $verifiedItems[] = [
                    'product_id'   => $productId,
                    'product_name' => $product['name'],
                    'price'        => $price,
                    'quantity'     => $qty,
                ];
            }

            // 3. 注文ヘッダ（orders）を登録
            $insOrder = $this->pdo->prepare("
                INSERT INTO orders (user_id, total_price, status, created_at)
                VALUES (:user_id, :total_price, 'pending', datetime('now', 'localtime'))
            ");
            $insOrder->execute([
                ':user_id'     => $userId,
                ':total_price' => $totalPrice,
            ]);
            $orderId = (int)$this->pdo->lastInsertId();

            // 4. 注文明細（order_items）を登録
            $insItem = $this->pdo->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, price, quantity)
                VALUES (:order_id, :product_id, :product_name, :price, :quantity)
            ");
            foreach ($verifiedItems as $vItem) {
                $insItem->execute([
                    ':order_id'     => $orderId,
                    ':product_id'   => $vItem['product_id'],
                    ':product_name' => $vItem['product_name'],
                    ':price'        => $vItem['price'],
                    ':quantity'     => $vItem['quantity'],
                ]);
            }

            // すべて成功したら確定！
            $this->pdo->commit();
            return $orderId;

        } catch (\Throwable $e) {
            // 途中でエラーが起きたらすべてロールバック
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * ステータスを更新する
     */
    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->pdo->prepare("UPDATE orders SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $status, ':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
