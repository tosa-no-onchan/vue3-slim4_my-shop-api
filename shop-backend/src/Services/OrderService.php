<?php
namespace App\Services;

use App\Models\OrderModel;
use InvalidArgumentException;

class OrderService
{
    public function __construct(private OrderModel $orderModel) {}

    public function getAllOrders(): array
    {
        return $this->orderModel->findAllWithItems();
    }

    public function changeOrderStatus(int $id, string $status): void
    {
        // 許可するステータス値のみ受け入れる
        $allowedStatuses = ['pending', 'shipped', 'cancelled'];
        if (!in_array($status, $allowedStatuses, true)) {
            throw new InvalidArgumentException('不正なステータスです');
        }

        $updated = $this->orderModel->updateStatus($id, $status);
        if (!$updated) {
            throw new InvalidArgumentException('対象の注文が見つかりません');
        }
    }

    // 注文処理
    public function placeOrder(array $customer, array $cartItems): int
    {
        if (empty($cartItems)) {
            throw new InvalidArgumentException('カートが空です');
        }
        if (
            empty(trim($customer['name'] ?? '')) ||
            empty(trim($customer['email'] ?? '')) ||
            empty(trim($customer['postal_code'] ?? '')) ||
            empty(trim($customer['address'] ?? ''))
        ) {
            throw new InvalidArgumentException('お届け先情報をすべて入力してください');
        }
        if (!filter_var($customer['email'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('正しいメールアドレスを入力してください');
        }

        return $this->orderModel->createOrderWithTransaction([
            'name'        => trim($customer['name']),
            'email'       => trim($customer['email']),
            'postal_code' => trim($customer['postal_code']),
            'address'     => trim($customer['address']),
        ], $cartItems);
    }

}
