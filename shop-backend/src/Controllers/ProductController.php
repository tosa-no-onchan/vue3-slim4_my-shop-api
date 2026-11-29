<?php
namespace App\Controllers;

use App\Services\ProductService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ProductController
{
  public function __construct(private ProductService $productService) {}

  // GET /products
  public function index(Request $request, Response $response): Response
  {
      $products = $this->productService->getAllProducts();
      $response->getBody()->write(json_encode($products, JSON_UNESCAPED_UNICODE));
      return $response->withHeader('Content-Type', 'application/json');
  }

  // POST /products (multipart/form-data 対応)
  public function store(Request $request, Response $response): Response
  {
      //$data = json_decode($request->getBody()->getContents(), true) ?? [];

      $data = $request->getParsedBody() ?? [];
      $uploadedFiles = $request->getUploadedFiles();
      $imageFile = $uploadedFiles['image'] ?? null;
      
      try {
          $created = $this->productService->registerProduct($data, $imageFile);
          $response->getBody()->write(json_encode($created, JSON_UNESCAPED_UNICODE));
          return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
      } catch (\InvalidArgumentException $e) {
          $response->getBody()->write(json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE));
          return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
      }
  }

  // GET /products/{id}
  public function show(Request $request, Response $response, array $args): Response
  {
      $id = (int)$args['id'];
      $product = $this->productService->getProductById($id);

      if (!$product) {
          $response->getBody()->write(json_encode(['error' => '商品が見つかりません'], JSON_UNESCAPED_UNICODE));
          return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
      }

      $response->getBody()->write(json_encode($product, JSON_UNESCAPED_UNICODE));
      return $response->withHeader('Content-Type', 'application/json');
  }

    // POST /products/{id} （画像を含む更新処理）
    public function update(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $data = $request->getParsedBody() ?? [];
        $uploadedFiles = $request->getUploadedFiles();
        $imageFile = $uploadedFiles['image'] ?? null;

        try {
            $updated = $this->productService->updateProduct($id, $data, $imageFile);
            $response->getBody()->write(json_encode($updated, JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json');
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }
    }

    // DELETE /products/{id} （削除処理）
    public function destroy(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        try {
            $this->productService->deleteProduct($id);
            $response->getBody()->write(json_encode(['status' => 'deleted']));
            return $response->withHeader('Content-Type', 'application/json');
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }
    }

}
