<?php

namespace App\Services;

use RuntimeException;

class MailService
{
    private string $templateDir;
    private string $fromAddress;
    private string $fromName;
    private string $adminEmail;
    private bool $isLocalDev;

    public function __construct(
        string $templateDir,
        string $fromAddress = 'noreply@netosa.com',
        string $fromName = 'Netosa オンラインショップ',
        string $adminEmail = 'admin@netosa.com'
    ) {
        $this->templateDir = rtrim($templateDir, '/');
        $this->fromAddress = $fromAddress;
        $this->fromName    = $fromName;
        $this->adminEmail  = $adminEmail;

        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $this->isLocalDev = (
            str_contains($host, 'localhost') ||
            str_contains($host, '127.0.0.1') ||
            str_starts_with($host, '192.168.')
        );
    }

    /**
     * 注文確定時に「購入者」と「管理者」の両方へメール送信する
     */
    public function sendOrderConfirmation(array $orderData): bool
    {
        // 注文明細行を組み立てる
        $itemsText = "";
        foreach ($orderData['items'] ?? [] as $item) {
            $name     = $item['product_name'] ?? $item['name'] ?? '商品';
            $price    = number_format((int)($item['price'] ?? 0));
            $qty      = (int)($item['quantity'] ?? 1);
            $subtotal = number_format((int)($item['price'] ?? 0) * $qty);
            $itemsText .= "・{$name}  {$price}円 × {$qty}点 = {$subtotal}円\n";
        }

        // テンプレートに差し込む変数マップ
        $vars = [
            '{{shop_name}}'      => $this->fromName,
            '{{order_id}}'       => (string)($orderData['id'] ?? '---'),
            '{{customer_name}}'  => $orderData['customer_name'] ?? 'お客様',
            '{{customer_email}}' => $orderData['customer_email'] ?? '',
            '{{total_amount}}'   => number_format((int)($orderData['total_amount'] ?? 0)),
            '{{items_text}}'     => rtrim($itemsText, "\n"),
        ];

        // ① 購入者向けメール（order_customer.txt を読み込んで置換）
        $customerBody = $this->renderTemplate('order_customer.txt', $vars);
        $customerSubject = "【{$this->fromName}】ご注文ありがとうございます（注文番号: #{$vars['{{order_id}}']}）";
        $res1 = $this->send($vars['{{customer_email}}'], $customerSubject, $customerBody);

        // ② 管理者向けメール（order_admin.txt を読み込んで置換）
        $adminBody = $this->renderTemplate('order_admin.txt', $vars);
        $adminSubject = "【新規注文通知】注文番号 #{$vars['{{order_id}}']}（{$vars['{{customer_name}}']} 様 / {$vars['{{total_amount}}']}円）";
        $res2 = $this->send($this->adminEmail, $adminSubject, $adminBody);

        return $res1 && $res2;
    }

    /**
     * 外部テキストファイルを読み込み、{{キー}} を置換する
     */
    private function renderTemplate(string $filename, array $vars): string
    {
        $path = $this->templateDir . '/' . $filename;
        if (!is_file($path)) {
            throw new RuntimeException("メールテンプレートが見つかりません: {$path}");
        }

        $content = file_get_contents($path);
        return str_replace(array_keys($vars), array_values($vars), $content);
    }

    /**
     * 実際のメール送信処理（ローカルではログ出力、Xserver本番では mb_send_mail）
     */
    private function send(string $to, string $subject, string $body): bool
    {
        if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            error_log(">>> MailService: 無効なメールアドレスのため送信スキップ: " . $to);
            return false;
        }

        if ($this->isLocalDev) {
            error_log("================ [LOCAL MAIL TEST] ================");
            error_log("To: {$to}");
            error_log("Subject: {$subject}");
            error_log("Body:\n{$body}");
            error_log("===================================================");
            return true;
        }

        mb_language('Japanese');
        mb_internal_encoding('UTF-8');

        $encodedFromName = mb_encode_mimeheader($this->fromName, 'UTF-8');
        $headers = [
            "From: {$encodedFromName} <{$this->fromAddress}>",
            "Reply-To: {$this->fromAddress}",
            "Content-Type: text/plain; charset=UTF-8",
            "Content-Transfer-Encoding: 8bit",
        ];

        $result = mb_send_mail($to, $subject, $body, implode("\r\n", $headers), "-f {$this->fromAddress}");

        if (!$result) {
            error_log(">>> MailService ERROR: メール送信に失敗しました To: {$to}");
        }

        return $result;
    }
}

