<?php
namespace App\Services;

use App\Entities\Product;
use App\Models\ProductModel;
use InvalidArgumentException;
use Psr\Http\Message\UploadedFileInterface;

class ProductService
{
    public function __construct(private ProductModel $productModel,
        private string $uploadDir, // 例: /path/to/public/uploads
        private string $img_url   // <--- これで、いいの?
    ) {}

    // 1. 商品一覧
    public function getAllProducts(): array
    {
        $products = $this->productModel->findAll();
        return array_map([$this, 'formatProductImage'], $products);
    }

    public function getProductById(int $id): ?Product
    {
        $product = $this->productModel->findById($id);
        return $product ? $this->formatProductImage($product) : null;
    }

    // 商品新規登録
    public function registerProduct(array $input, ?UploadedFileInterface $imageFile): Product
    {
        // ビジネスルール（例：価格チェック）
        if (empty($input['name']) || ($input['price'] ?? -1) < 0) {
            throw new InvalidArgumentException('商品名と正しい価格を入力してください');
        }

        $imagePath = null;
        // 画像がアップロードされている場合の処理
        if ($imageFile && $imageFile->getError() === UPLOAD_ERR_OK) {
            $imagePath = $this->saveImage($imageFile);
        }

        //$product = Product::fromArray($input);
        //$newId = $this->productModel->insert($product);
        //$product->id = $newId;

        $product = new Product(
            id: null,
            name: trim($input['name']),
            price: (int)$input['price'],
            stock: (int)($input['stock'] ?? 0),
            image_path: $imagePath
        );
        $product->id = $this->productModel->insert($product);
        return $product;
    }

    // 商品変更
    public function updateProduct(int $id, array $input, ?UploadedFileInterface $newImageFile): Product
    {
        $existing = $this->productModel->findById($id);
        if (!$existing) {
            throw new InvalidArgumentException('対象の商品が見つかりません');
        }

        if (empty($input['name']) || ($input['price'] ?? -1) < 0) {
            throw new InvalidArgumentException('商品名と正しい価格を入力してください');
        }

        $imagePath = $existing->image_path;

        // 新しい画像がアップロードされた場合
        if ($newImageFile && $newImageFile->getError() === UPLOAD_ERR_OK) {
            // 1. 新しい画像を保存
            $newPath = $this->saveImage($newImageFile);
            // 2. 古い画像ファイルがサーバーにあれば削除（ゴミを残さない）
            $this->deleteImageFile($existing->image_path);
            $imagePath = $newPath;
        }

        $updated = new Product(
            id: $id,
            name: trim($input['name']),
            price: (int)$input['price'],
            stock: (int)($input['stock'] ?? 0),
            image_path: $imagePath
        );

        $this->productModel->update($updated);
        return $updated;
    }

    // 商品削除
    public function deleteProduct(int $id): void
    {
        $existing = $this->productModel->findById($id);
        if (!$existing) {
            throw new InvalidArgumentException('対象の商品が見つかりません');
        }

        // DBからレコード削除 ＆ 画像ファイル削除
        $this->productModel->delete($id);
        $this->deleteImageFile($existing->image_path);
    }
    
    private function saveImage(UploadedFileInterface $file): string
    {
        // 1. セキュリティチェック：許可する画像形式のみ受け入れる
        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        $mimeType = $file->getClientMediaType();
        if (!isset($allowedTypes[$mimeType])) {
            throw new InvalidArgumentException('JPG, PNG, WebP形式の画像のみアップロードできます');
        }
        // 2. ランダムな一意のファイル名を生成（上書き・ディレクトリトラバーサル防止）
        $ext = $allowedTypes[$mimeType];
        $filename = bin2hex(random_bytes(12)) . '.' . $ext;
        $destination = rtrim($this->uploadDir, '/') . '/' . $filename;

        // 3. ファイルを移動して保存
        $file->moveTo($destination);

        //print("saveImage(): #1 \$filename:".$filename);
        // PHPのエラーログ（およびC++サーバーの標準エラー出力）に出す
        //error_log(">>> saveImage(): #1 \$filename: " . $filename);

        // ブラウザからアクセスする公開パスを返す
        //return '/uploads/' . $filename;
        //return '/shop/uploads/' . $filename;
        //return rtrim($this->img_url, '/') . '/' . $filename;
        return $filename;   //  <--- パスを入れないで、DB に登録 by nishi 2026.11.29
    }

    /**
     * サーバー上の画像ファイルを安全に削除するヘルパー
     */
    private function deleteImageFile(?string $imagePath): void
    {
        if (!$imagePath) return;
        $filename = basename($imagePath); // パストラバーサル防止のためファイル名のみ抽出
        $fullPath = rtrim($this->uploadDir, '/') . '/' . $filename;
        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }

    /**
     * Productエンティティの image_path に公開URLプレフィックスを付与する
     */
    private function formatProductImage(Product $product): Product
    {
        if (!empty($product->image_path)) {
            if (!str_starts_with($product->image_path, '/') && !str_starts_with($product->image_path, 'http')) {
                $product->image_path = rtrim($this->img_url, '/') . '/' . $product->image_path;
            }
        }
        return $product;
    }
}

