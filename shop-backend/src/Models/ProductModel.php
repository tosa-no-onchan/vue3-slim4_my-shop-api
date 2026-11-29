<?php
namespace App\Models;

use App\Entities\Product;
use PDO;

class ProductModel
{
    public function __construct(private PDO $pdo) {}

    /** @return Product[] */
    public function findAll(): array
    {
        // ★ここをいじれば自由にSQLを変更できます
        $sql = "SELECT id, name, price, stock, image_path FROM products ORDER BY id DESC";
        $stmt = $this->pdo->query($sql);
        
        $products = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $products[] = Product::fromArray($row);
        }
        return $products;
    }

    public function insert(Product $product): int
    {
        $sql = "INSERT INTO products (name, price, stock, image_path) VALUES (:name, :price, :stock, :image_path)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':name'  => $product->name,
            ':price' => $product->price,
            ':stock' => $product->stock,
            ':image_path' => $product->image_path,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function findById(int $id): ?Product
    {
        $sql = "SELECT id, name, price, stock, image_path FROM products WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? Product::fromArray($row) : null;
    }

    public function update(Product $product): void
    {
        $sql = "UPDATE products 
                SET name = :name, price = :price, stock = :stock, image_path = :image_path 
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id'         => $product->id,
            ':name'       => $product->name,
            ':price'      => $product->price,
            ':stock'      => $product->stock,
            ':image_path' => $product->image_path,
        ]);
    }

    public function delete(int $id): void
    {
        $sql = "DELETE FROM products WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
    }

}

