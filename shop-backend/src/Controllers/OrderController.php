<?php
namespace App\Controllers;

use App\Services\OrderService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class OrderController
{
    public function __construct(private OrderService $orderService) {}

    // GET /admin/orders
    public function index(Request $request, Response $response): Response
    {
        $orders = $this->orderService->getAllOrders();
        $response->getBody()->write(json_encode($orders, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    }

    // POST /admin/orders/{id}/status
    public function updateStatus(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $data = json_decode($request->getBody()->getContents(), true) ?? [];
        $status = $data['status'] ?? '';

        try {
            $this->orderService->changeOrderStatus($id, $status);
            $response->getBody()->write(json_encode(['status' => 'updated', 'new_status' => $status]));
            return $response->withHeader('Content-Type', 'application/json');
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }
    }

    // POST /orders （利用者からの注文確定リクエスト）
    public function store(Request $request, Response $response): Response
    {
        $data = json_decode($request->getBody()->getContents(), true) ?? [];
        $customer = $data['customer'] ?? [];
        $items = $data['items'] ?? [];

        try {
            $orderId = $this->orderService->placeOrder($customer, $items);
            $response->getBody()->write(json_encode([
                'status'   => 'success',
                'order_id' => $orderId
            ], JSON_UNESCAPED_UNICODE));
            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }
    }    

}
