<?php
$csvPath = __DIR__ . '/data.csv';
$headers = [];
$rows = [];
$errorMessage = null;

if (!is_readable($csvPath)) {
    http_response_code(500);
    $errorMessage = 'CSVファイルを読み込めません。';
} else {
    $file = fopen($csvPath, 'rb');

    if ($file === false) {
        http_response_code(500);
        $errorMessage = 'CSVファイルを開けません。';
    } else {
        $headers = fgetcsv($file);

        if ($headers !== false && isset($headers[0]) && substr($headers[0], 0, 3) === "\xEF\xBB\xBF") {
            $headers[0] = substr($headers[0], 3);
        }

        if ($headers !== false) {
            while (($row = fgetcsv($file)) !== false) {
                $rows[] = $row;
            }
        } else {
            $headers = [];
        }

        fclose($file);
    }
}

function escapeHtml($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CSVデータ一覧</title>
    <style>
        :root {
            color-scheme: light;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #1f2937;
            background: #f3f4f6;
        }

        body {
            margin: 0;
            padding: 32px;
        }

        main {
            max-width: 1440px;
            margin: 0 auto;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 1.75rem;
        }

        .summary {
            margin: 0 0 20px;
            color: #4b5563;
        }

        .table-container {
            overflow-x: auto;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #fff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th,
        td {
            min-width: 130px;
            padding: 12px 14px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        th {
            position: sticky;
            top: 0;
            background: #eef2ff;
            font-weight: 600;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        .message {
            padding: 16px;
            border-radius: 8px;
            background: #fff;
        }

        .error {
            color: #b91c1c;
        }

        @media (max-width: 600px) {
            body {
                padding: 16px;
            }
        }
    </style>
</head>
<body>
<main>
    <h1>CSVデータ一覧</h1>
    <?php if ($errorMessage !== null): ?>
        <p class="message error"><?= escapeHtml($errorMessage) ?></p>
    <?php elseif ($headers === []): ?>
        <p class="message">CSVに表示するデータがありません。</p>
    <?php else: ?>
        <p class="summary"><?= count($rows) ?>件のデータ</p>
        <div class="table-container">
            <table>
                <thead>
                <tr>
                    <?php foreach ($headers as $header): ?>
                        <th scope="col"><?= escapeHtml($header) ?></th>
                    <?php endforeach; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($headers as $index => $header): ?>
                            <td><?= escapeHtml($row[$index] ?? '') ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
</body>
</html>