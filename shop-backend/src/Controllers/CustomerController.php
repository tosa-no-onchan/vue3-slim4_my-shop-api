<?php
namespace App\Controllers;

use App\Services\CustomerService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class CustomerController
{
    public function __construct(private CustomerService $customerService) {}

    // GET /admin/users
    public function index(Request $request, Response $response): Response
    {
        $customers = $this->customerService->getAllCustomers();
        $response->getBody()->write(json_encode($customers, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    }
}

