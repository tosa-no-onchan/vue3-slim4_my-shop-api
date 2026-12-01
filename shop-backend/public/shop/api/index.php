<?php
use App\Database\DatabaseInitializer;   // DB migration
use App\Controllers\ProductController;
use App\Models\ProductModel;
use App\Services\ProductService;
use Slim\Factory\AppFactory;
// 注文情報
use App\Models\OrderModel;
use App\Services\OrderService;
use App\Controllers\OrderController;
// 利用者情報
use App\Models\CustomerModel;
use App\Services\CustomerService;
use App\Controllers\CustomerController;

// 管理者認証
use App\Controllers\AdminAuthController;
use App\Middleware\AdminAuthMiddleware;

// Mail 
use App\Services\MailService;

// ★一時的なデバッグ用：画像アップロードリクエストが来たときだけ中身をファイルに書き出す
//if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data') !== false) {
//    $debugLog = [
//        'CONTENT_TYPE'   => $_SERVER['CONTENT_TYPE'] ?? '(なし)',
//        'CONTENT_LENGTH' => $_SERVER['CONTENT_LENGTH'] ?? '(なし)',
//        'POST'           => $_POST,
//        'FILES'          => $_FILES,
//        'raw_input_size' => strlen(file_get_contents('php://input')),
//    ];
//    file_put_contents(__DIR__ . '/upload_debug.txt', print_r($debugLog, true));
//}


// ★HTTPかHTTPSかを自動判定（ローカル開発時は false、本番HTTPS時は true になる）
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
           || (($_SERVER['SERVER_PORT'] ?? null) == 443);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,          // ブラウザを閉じるまで有効
        'path'     => '/',
        'httponly' => true,       // JavaScriptからのCookie盗み見を防止
        'secure'   => $isHttps,   // HTTPS時のみ送信（ローカルHTTPでもそのまま動く！）
        'samesite' => 'Lax',      // CSRF攻撃対策
    ]);
    session_start();
}

require_once './define_variables.php';

if($Fserver == 'local'){
    //require __DIR__ . '/../vendor/autoload.php';
    require __DIR__ . '/../../../vendor/autoload.php';  //（3階層上へ変更）
    // 1. SQLite3 接続（エラー時に例外を投げる設定）
    //$pdo = new PDO('sqlite:' . __DIR__ . '/../database/shop.sqlite');
    $pdo = new PDO('sqlite:' . __DIR__ . '/../../../database/shop.sqlite'); //（3階層上へ変更）
    $templateDir = __DIR__ . '/../../../templates';
}
// x-server
else{
    require __DIR__ . '/../../../shop-backend/vendor/autoload.php';  //（3階層上へ変更）
    // 1. SQLite3 接続（エラー時に例外を投げる設定）
    $pdo = new PDO('sqlite:' . __DIR__ . '/../../../shop-backend/database/shop.sqlite'); //（3階層上へ変更）
    $templateDir = __DIR__ . '/../../../shop-backend/templates';
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ★自動テーブル作成・カラム追加・初期管理者作成を実行
(new DatabaseInitializer($pdo))->initialize();

// file upload の 画像保存先の物理パスを渡す
//$uploadDir = __DIR__ . '/uploads';
$uploadDir = __DIR__ . '/../uploads';   //（1階層上の shop/uploads へ変更）
$img_url = '/shop/uploads';  // こいつを追加する

// 2. Model -> Service -> Controller の組み立て
$productModel      = new ProductModel($pdo);
//$productService    = new ProductService($productModel);
$productService = new ProductService($productModel, $uploadDir, $img_url);

$mailService = new MailService(
    $templateDir,
    'noreply@netosa.com',
    'Netosa オンラインショップ',
    'info@netosa.com'
);

$productController = new ProductController($productService);

// 管理者認証
$adminAuthController = new AdminAuthController($pdo);

// 注文情報
$orderModel      = new OrderModel($pdo);
$orderService    = new OrderService($orderModel);
$orderController = new OrderController($orderService);

// 利用者情報
$customerModel      = new CustomerModel($pdo);
$customerService    = new CustomerService($customerModel);
$customerController = new CustomerController($customerService);


// 3. Slim アプリ作成
$app = AppFactory::create();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(true, true, true); // 本番公開時は第1引数を false にする


// ★レンタルサーバーで /api 配下に置く場合はコメントを外す
// $app->setBasePath('/api');
$app->setBasePath('/shop/api');     // を有効化

// 4. ルーティング定義 (公開api)
$app->get('/products', [$productController, 'index']);
$app->get('/products/{id}', [$productController, 'show']); // ★追加
$app->post('/orders', [$orderController, 'store']); // ★追加

// ★管理者専用API（未ログイン時は 401 エラーでブロック）
$app->post('/products', [$productController, 'store'])->add(new AdminAuthMiddleware());
$app->post('/products/{id}', [$productController, 'update'])->add(new AdminAuthMiddleware());   // ★追加
$app->delete('/products/{id}', [$productController, 'destroy'])->add(new AdminAuthMiddleware()); // ★追加
// 管理者/注文情報
$app->get('/admin/orders', [$orderController, 'index'])->add(new AdminAuthMiddleware());
$app->post('/admin/orders/{id}/status', [$orderController, 'updateStatus'])->add(new AdminAuthMiddleware());
// 管理者/利用者情報
$app->get('/admin/users', [$customerController, 'index'])->add(new AdminAuthMiddleware());

// 管理者認証API
$app->post('/admin/login', [$adminAuthController, 'login']);
$app->post('/admin/logout', [$adminAuthController, 'logout']);
$app->get('/admin/me', [$adminAuthController, 'me']);

$app->run();

