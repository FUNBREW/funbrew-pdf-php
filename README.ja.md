# PDFBrew PHP SDK

PDFBrew APIのPHPクライアントライブラリです。

## インストール

```bash
composer require funbrew/pdf-php:^1.4
```

パッケージが見つからないと表示されたら、先に GitHub のリポジトリを追加してから、もう一度実行してください。

```bash
composer config repositories.funbrew-pdf-php vcs https://github.com/FUNBREW/funbrew-pdf-php
```

## 使い方

```php
use Funbrew\Pdf\FunbrewPdf;

$pdf = new FunbrewPdf('sk-your-api-key');

// HTML → PDF
$result = $pdf->fromHtml('<h1>Hello World</h1>');
echo $result['data']['download_url'];

// URL → PDF
$result = $pdf->fromUrl('https://example.com');

// Markdown → PDF
$result = $pdf->fromMarkdown('# Hello World', 'modern');

// Markdownテーマ一覧を取得
$themes = $pdf->markdownThemes();

// テンプレート → PDF
$result = $pdf->fromTemplate('invoice', [
    'company_name' => 'FUNBREW Inc.',
    'amount' => '100,000',
]);

// PDF生成 + メール送信
$result = $pdf->fromHtmlWithEmail(
    '<h1>請求書</h1>',
    'customer@example.com',
    '請求書をお送りします',
);

// テストモード（カウント除外 + TEST透かし）
$result = $pdf->test('<h1>Test</h1>');

// ファイル情報
$info = $pdf->info('uuid.pdf');

// ダウンロード
$content = $pdf->download('uuid.pdf');
file_put_contents('output.pdf', $content);

// 削除
$pdf->delete('uuid.pdf');

// 利用状況
$usage = $pdf->usage();
```

## Markdownプレビュー

```php
$preview = $pdf->markdownPreview('# Hello', 'modern');
echo $preview['data']['html'];
```

## SaaS管理API

テンプレート・Webhook・外部ストレージ設定の管理（SaaSエディションのみ）。

```php
// Templates
$pdf->templates();
$pdf->createTemplate('Invoice', 'invoice', '<h1>{{ name }}</h1>', [
    ['name' => 'name', 'required' => true],
]);
$pdf->updateTemplate(42, ['html_content' => '<h1>Updated</h1>']);
$pdf->deleteTemplate(42);

// Webhooks
$pdf->webhooks();
$pdf->createWebhook('https://example.com/hook', ['pdf.generated']);
$pdf->updateWebhook(7, ['is_active' => false]);
$pdf->deleteWebhook(7);

// 外部ストレージ設定
$pdf->storageConfig();
$pdf->createStorageConfig('s3', ['bucket' => 'my-bucket', 'region' => 'us-east-1']);
$pdf->updateStorageConfig(['is_active' => false]);
$pdf->deleteStorageConfig();
```

## テキスト抽出

```php
$result = $pdf->extractText('uuid.pdf');
echo $result['data']['text'];

// ページごとに取得
$result = $pdf->extractText('uuid.pdf', ['pages' => '1,3', 'per_page' => true]);
```

## メタデータ

```php
// 読み取り
$meta = $pdf->metadata('uuid.pdf');
echo $meta['data']['title'];

// 設定
$result = $pdf->metadata('uuid.pdf', ['title' => '請求書', 'author' => 'FUNBREW']);
```

## ページ番号挿入

```php
$result = $pdf->pageNumbers('uuid.pdf', ['position' => 'top-right', 'format' => 'Page {page} of {total}']);
```

## PDF/A変換

```php
$result = $pdf->toPdfA('uuid.pdf');          // PDF/A-2b（デフォルト）
$result = $pdf->toPdfA('uuid.pdf', '1b');    // PDF/A-1b
```

## PDF→画像変換

```php
// 全ページをPNGに変換
$result = $pdf->toImage('uuid.pdf');

// JPGに変換（カスタムDPI）
$result = $pdf->toImage('uuid.pdf', 'jpg', ['pages' => '1,3', 'dpi' => 300]);
```

## PDF分割 / 回転 / 圧縮

```php
// PDF分割（ページ抽出）
$result = $pdf->split('uuid.pdf', '1-3');
$result = $pdf->split('uuid.pdf', '1,3,5');

// ページ回転（90, 180, 270）
$result = $pdf->rotate('uuid.pdf', 90);
$result = $pdf->rotate('uuid.pdf', 180, '1,3'); // 特定ページのみ

// PDF圧縮（low, medium, high）
$result = $pdf->compress('uuid.pdf');
echo $result['data']['savings_percent'] . '%';
$result = $pdf->compress('uuid.pdf', 'low');
```

## 用紙サイズ・ヘッダー・フッター

用紙の幅と高さは mm で指定します（20〜1200。必ず両方。`page-size`・`orientation` とは同時に使えません）。ヘッダーとフッターは文字だけで、左（`left`）・中央（`center`）・右（`right`）に各200文字まで入れられます。`{page}` はページ番号、`{total}` は総ページ数になります。

```php
$label = $pdf->fromHtml('<h1>Label</h1>', [
    'options' => ['page-width' => 62, 'page-height' => 80, 'margin-top' => 5, 'margin-bottom' => 5],
]);

$report = $pdf->fromHtml('<h1>Report</h1>', [
    'options' => ['page-size' => 'A4', 'header-right' => 'CONFIDENTIAL', 'footer-center' => '{page} / {total}'],
]);
```

## テンプレートの繰り返しと明細

`{{#each rows}} ... {{/each}}` で繰り返す変数は、配列で渡します。type が `line_items` の変数を配列で渡すと、小計・消費税・合計を行から計算します。各行は `description` と、`amount` か `unit_price` のどちらかが必須です。

```php
$list = $pdf->fromTemplate('price-list', [
    'rows' => [['label' => 'A', 'value' => '100'], ['label' => 'B', 'value' => '200']],
]);

$invoice = $pdf->fromTemplate('invoice', [
    'company_name' => 'Sample Inc.',
    'invoice_number' => 'INV-2026-001',
    'date' => '2026-11-30',
    'issuer_name' => 'Your Company Inc.',
    'items' => [
        ['description' => 'Maintenance', 'quantity' => 2, 'unit' => 'h', 'unit_price' => 25000],
        ['description' => 'Lunch boxes', 'amount' => 5000, 'tax_rate' => 8],
    ],
]);
```

## 一括生成でテンプレートを使う

1回に100件までです。1件でも誤りがあると、422 を返して全件を受け付けません。

```php
$batch = $pdf->batch([
    ['type' => 'template', 'template' => 'price-list', 'reference' => 'list-1', 'variables' => ['rows' => [['label' => 'A', 'value' => '100']]]],
    ['type' => 'template', 'template' => 'price-list', 'reference' => 'list-2', 'variables' => ['rows' => [['label' => 'B', 'value' => '200']]]],
]);
$status = $pdf->batchStatus($batch['data']['batch_id']);
```

## 送り直しても二重に作らない

PDF を作る・加工するメソッドに `idempotency_key` を渡すと、24時間以内に同じ値で同じ内容を送り直しても、新しく作らずに最初の結果を返します（月の件数にも数えません）。値は PDF ごとに変えてください。文字の取り出しでは使えません（渡しても無視されます）。

```php
$pdf->fromHtml('<h1>Invoice</h1>', ['idempotency_key' => 'invoice-2026-001']);
$pdf->batch($items, ['idempotency_key' => 'batch-2026-11']);
```

## オプション

```php
$result = $pdf->fromHtml('<h1>Hello</h1>', [
    'options' => ['page-size' => 'A3', 'orientation' => 'Landscape'],
    'expiration_hours' => 168,
    'max_downloads' => 5,
    'password' => 'secret',
    'watermark' => 'CONFIDENTIAL',
]);
```

## エラー処理

```php
use Funbrew\Pdf\FunbrewException;

try {
    $result = $pdf->fromHtml('<h1>Hello</h1>');
} catch (FunbrewException $e) {
    echo $e->getMessage();  // エラーの内容
    echo $e->getCode();     // HTTP ステータスコード
    echo $e->errorCode;     // "monthly_limit" などの API の error の値（無ければ null）
}
```
