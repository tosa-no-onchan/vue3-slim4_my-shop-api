### vue3-slim4_my-shop-api  
  
Ubuntu 24.04 PHP8 Vue3 + Slim4 で、Shopping Cart Web App  
  
DB: SQLite3  
DB access Model は、 Service / Model / Entities 構成です。  

レンタルサーバーのバーチャルドメイン(X-server など) で、簡単に動作確認ができるように作成しました。  
また、ローカル PC での開発 and テストには、おんちゃんが作った、 C++ 簡易 Http Server で最適に動くように、  
合わせて、調整してあります。  

今回の目的は、 Slim4 軽量 フレームワークで作った、 Web App が、X-server のバーチャルドメインで、  
動かせるかの確認の為に作成しました。  
あくまでも、テスト用の Shopping Cart Web App です。  

実際に、使うには、本コードをベースに、 生成Ai(Gemini など)に、読み込ませて、  
さらなる機能を追加しとうせ!!  
  
#### 開発環境の設定。  
1) 必要なパッケージのインストール（Ubuntu 24.04）  
$ sudo apt update  
$ sudo apt install -y php-cli php-sqlite3 php-mbstring php-xml composer unzip

#### 1. リポジトリを取得
$ git clone https://github.com/tosa-no-onchan/vue3-slim4_my-shop-api.git  my-shop-api  
$ cd my-shop-api  
  
#### 2. Slim 4（PHP）側のライブラリ復元（composer.json から vendor/ を自動生成）  
$ cd shop-backend  
$ composer install  

#### ※ Apache / C++サーバーからSQLiteや画像へ書き込めるよう権限を付与  
$ chmod 775 database public/shop/uploads  
  
#### 3. Vue 3（フロントエンド）側のライブラリ復元 ＆ ビルド  
$ cd ../vue-shop-frontend  
$ npm install  
  
#### 開発サーバーで動かす場合  
$ npm run dev  
  
#### 本番（ビルド版）として出力する場合  
$ npm run build  
上記場合は、下記フォルダー下に、frontend 側の index.html、assets フォルダーが、インストールされます。    
my-shop-api/shop-backend/public/  
```
  shop/
    .htaccess
    index.html
    favicon.ico
    api/
      .htaccess
      define_variables.php
      index.php
    assets/
    uploads/
```

#### X-server にアップロードした、フォルダー構成  
```
shop-backend/
  etc フォルダー
public_html/
  shop/
    .htaccess
    index.html
    favicon.ico
    api/
      .htaccess
      define_variables.php
      index.php
    assets/
    uploads/
```
##### ブラウザーでのアクセスは、  
https://www.your-domian/shop  --- 利用者側  
https://www.your-domian/shop/admin  --- 管理者側  


#### 参照  
[Ubuntu 24.04 PHP Vue3 + Slim4 で、Shopping Cart Site 作成。](https://www.netosa.com/blog/2026/11/ubuntu-2404-php-vue3-slim4-shpping-cart-site.html)  

Ubuntu 24.04 PC で、手軽に Http Server を試すなら、おんちゃんの C++ 自作簡易 Http Server がお勧めぞね!!  
[C++ Light Http Server](https://github.com/tosa-no-onchan/raspi-java-http/tree/main/workspace-raspi/light_http_servers)  


  


  
