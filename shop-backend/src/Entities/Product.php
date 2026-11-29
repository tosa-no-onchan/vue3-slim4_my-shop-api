<?php
namespace App\Entities;

class Product
{
    public function __construct(
        public ?int $id,
        public string $name,
        public int $price,
        public int $stock,
        public ?string $image_path = null
    ) {}

    // DBの連想配列からEntityを生成するヘルパー
    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id']) ? (int)$data['id'] : null,
            name: $data['name'],
            price: (int)$data['price'],
            stock: (int)($data['stock'] ?? 0),
            image_path: $data['image_path'] ?? null
        );
    }
}
