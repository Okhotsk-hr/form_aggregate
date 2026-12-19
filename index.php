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

function getQuestionAnswers($rows, $index)
{
    $answers = [];

    foreach ($rows as $rowIndex => $row) {
        $answer = trim((string) ($row[$index] ?? ''));
        if ($answer !== '') {
            $answers[] = ['rowIndex' => $rowIndex, 'answer' => $answer];
        }
    }

    return $answers;
}

function renderQuestionSummary($rows, $index)
{
    $answers = getQuestionAnswers($rows, $index);
    $counts = [];
    $numeric = count($answers) > 0;

    foreach ($answers as $item) {
        $answer = $item['answer'];
        $counts[$answer] = ($counts[$answer] ?? 0) + 1;
        if (!is_numeric($answer)) {
            $numeric = false;
        }
    }

    if ($numeric) {
        uksort($counts, function ($left, $right) {
            return (float) $left <=> (float) $right;
        });
    }

    echo '<p class="answer-count">' . count($answers) . ' 件の回答</p>';
    if ($answers === []) {
        echo '<p class="empty-answer">回答はありません。</p>';
        return;
    }

    if ($numeric) {
        $maxCount = max($counts);
        echo '<div class="chart" role="list">';
        foreach ($counts as $answer => $count) {
            $width = ($count / $maxCount) * 100;
            echo '<div class="chart-row" role="listitem">';
            echo '<span class="chart-label">' . escapeHtml($answer) . '</span>';
            echo '<span class="chart-track"><span class="chart-bar" style="width:' . escapeHtml(number_format($width, 2, '.', '')) . '%"></span></span>';
            echo '<span class="chart-count">' . $count . '</span>';
            echo '</div>';
        }
        echo '</div>';
        return;
    }

    echo '<ul class="text-summary">';
    foreach ($counts as $answer => $count) {
        echo '<li><span>' . nl2br(escapeHtml($answer)) . '</span>';
        if ($count > 1) {
            echo '<span class="answer-repeat">' . $count . ' 件</span>';
        }
        echo '</li>';
    }
    echo '</ul>';
}

$questionIndexes = $headers === [] ? [] : array_slice(array_keys($headers), 1);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>フォームの回答</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Arial, "Noto Sans JP", sans-serif;
            color: #202124;
            background: #f0ebf8;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 32px 20px;
        }

        main {
            max-width: 1000px;
            margin: 0 auto;
        }

        h1 {
            margin: 0 0 20px;
            font-size: 1.65rem;
            font-weight: 400;
        }

        .tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            border-bottom: 1px solid #dadce0;
        }

        .tab {
            padding: 12px 20px;
            border: 0;
            border-bottom: 3px solid transparent;
            background: transparent;
            color: #5f6368;
            font: inherit;
            cursor: pointer;
        }

        .tab[aria-selected="true"] {
            border-bottom-color: #673ab7;
            color: #673ab7;
            font-weight: 600;
        }

        .panel,
        .question-card,
        .individual-card {
            margin-bottom: 16px;
            padding: 22px 24px;
            border: 1px solid #dadce0;
            border-radius: 10px;
            background: #fff;
        }

        .panel h2,
        .question-card h2 {
            margin: 0 0 12px;
            font-size: 1.1rem;
            font-weight: 500;
            line-height: 1.5;
        }

        .response-total {
            margin: 0;
            color: #5f6368;
        }

        .answer-count {
            margin: 0 0 18px;
            color: #5f6368;
            font-size: 0.9rem;
        }

        .chart {
            display: grid;
            gap: 12px;
        }

        .chart-row {
            display: grid;
            grid-template-columns: minmax(36px, 70px) 1fr 36px;
            gap: 12px;
            align-items: center;
        }

        .chart-label,
        .chart-count {
            font-size: 0.9rem;
        }

        .chart-count {
            text-align: right;
            color: #5f6368;
        }

        .chart-track {
            height: 12px;
            overflow: hidden;
            border-radius: 8px;
            background: #f1f3f4;
        }

        .chart-bar {
            display: block;
            height: 100%;
            border-radius: inherit;
            background: #673ab7;
        }

        .text-summary {
            display: grid;
            gap: 12px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .text-summary li {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid #eee;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .text-summary li:last-child {
            padding-bottom: 0;
            border-bottom: 0;
        }

        .answer-repeat {
            flex: 0 0 auto;
            color: #5f6368;
        }

        .question-picker,
        .response-picker,
        .navigation button {
            min-height: 40px;
            padding: 8px 12px;
            border: 1px solid #dadce0;
            border-radius: 6px;
            background: #fff;
            color: inherit;
            font: inherit;
        }

        .question-picker {
            width: 100%;
            margin-bottom: 16px;
        }

        .question-detail[hidden],
        .tab-panel[hidden] {
            display: none;
        }

        .navigation {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
        }

        .navigation button {
            cursor: pointer;
        }

        .navigation button:disabled {
            cursor: default;
            opacity: 0.5;
        }

        .individual-card h2 {
            margin: 0 0 8px;
            font-size: 1rem;
            font-weight: 500;
            line-height: 1.5;
        }

        .individual-answer {
            margin: 0;
            line-height: 1.65;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .timestamp {
            margin: 0 0 16px;
            color: #5f6368;
            font-size: 0.9rem;
        }

        .message {
            padding: 18px 20px;
            border-radius: 8px;
            background: #fff;
        }

        .error {
            color: #b91c1c;
        }

        @media (max-width: 600px) {
            body {
                padding: 20px 12px;
            }

            .panel,
            .question-card,
            .individual-card {
                padding: 18px 16px;
            }

            .tab {
                flex: 1;
                padding-right: 8px;
                padding-left: 8px;
            }

            .chart-row {
                grid-template-columns: 38px 1fr 28px;
                gap: 8px;
            }
        }
    </style>
</head>
<body>
<main>
    <h1>フォームの回答</h1>
    <?php if ($errorMessage !== null): ?>
        <p class="message error"><?= escapeHtml($errorMessage) ?></p>
    <?php elseif ($headers === []): ?>
        <p class="message">CSVに表示するデータがありません。</p>
    <?php else: ?>
        <div class="tabs" role="tablist" aria-label="回答の表示方法">
            <button class="tab" id="tab-summary" type="button" role="tab" aria-selected="true" aria-controls="panel-summary">要約</button>
            <button class="tab" id="tab-questions" type="button" role="tab" aria-selected="false" aria-controls="panel-questions" tabindex="-1">質問</button>
            <button class="tab" id="tab-individual" type="button" role="tab" aria-selected="false" aria-controls="panel-individual" tabindex="-1">個別</button>
        </div>

        <section class="tab-panel" id="panel-summary" role="tabpanel" aria-labelledby="tab-summary">
            <div class="panel">
                <h2>回答数</h2>
                <p class="response-total"><?= count($rows) ?> 件の回答</p>
            </div>
            <?php foreach ($questionIndexes as $index): ?>
                <article class="question-card">
                    <h2><?= escapeHtml($headers[$index]) ?></h2>
                    <?php renderQuestionSummary($rows, $index); ?>
                </article>
            <?php endforeach; ?>
            <?php if ($questionIndexes === []): ?>
                <p class="message">質問項目がありません。</p>
            <?php endif; ?>
        </section>

        <section class="tab-panel" id="panel-questions" role="tabpanel" aria-labelledby="tab-questions" hidden>
            <?php if ($questionIndexes !== []): ?>
                <label for="question-picker">質問を選択</label>
                <select class="question-picker" id="question-picker">
                    <?php foreach ($questionIndexes as $position => $index): ?>
                        <option value="<?= $position ?>"><?= escapeHtml($headers[$index]) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php foreach ($questionIndexes as $position => $index): ?>
                    <article class="question-card question-detail" data-question="<?= $position ?>"<?= $position === 0 ? '' : ' hidden' ?>>
                        <h2><?= escapeHtml($headers[$index]) ?></h2>
                        <?php renderQuestionSummary($rows, $index); ?>
                        <h3>回答</h3>
                        <?php $answers = getQuestionAnswers($rows, $index); ?>
                        <?php if ($answers === []): ?>
                            <p class="empty-answer">回答はありません。</p>
                        <?php else: ?>
                            <ul class="text-summary">
                                <?php foreach ($answers as $item): ?>
                                    <li>
                                        <span><?= nl2br(escapeHtml($item['answer'])) ?></span>
                                        <span class="answer-repeat"><?= escapeHtml($rows[$item['rowIndex']][0] ?? '') ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="message">質問項目がありません。</p>
            <?php endif; ?>
        </section>

        <section class="tab-panel" id="panel-individual" role="tabpanel" aria-labelledby="tab-individual" hidden>
            <?php if ($rows === []): ?>
                <p class="message">回答データがありません。</p>
            <?php else: ?>
                <div class="navigation">
                    <button id="previous-response" type="button">前へ</button>
                    <label for="response-picker"><span id="response-position">1 / <?= count($rows) ?></span></label>
                    <select class="response-picker" id="response-picker" aria-label="回答を選択">
                        <?php foreach ($rows as $rowIndex => $row): ?>
                            <?php $responseTime = trim((string) ($row[0] ?? '')); ?>
                            <option value="<?= $rowIndex ?>">回答 <?= $rowIndex + 1 ?><?= $responseTime === '' ? '' : ' - ' . escapeHtml($responseTime) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button id="next-response" type="button">次へ</button>
                </div>
                <?php foreach ($rows as $rowIndex => $row): ?>
                    <div class="individual-response" data-response="<?= $rowIndex ?>"<?= $rowIndex === 0 ? '' : ' hidden' ?>>
                        <?php if (trim((string) ($row[0] ?? '')) !== ''): ?>
                            <p class="timestamp"><?= escapeHtml($headers[0]) ?>: <?= escapeHtml($row[0]) ?></p>
                        <?php endif; ?>
                        <?php foreach ($questionIndexes as $index): ?>
                            <article class="individual-card">
                                <h2><?= escapeHtml($headers[$index]) ?></h2>
                                <p class="individual-answer"><?= ($row[$index] ?? '') === '' ? '（未回答）' : nl2br(escapeHtml($row[$index])) ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
<script>
    const tabs = Array.from(document.querySelectorAll('[role="tab"]'));
    const panels = Array.from(document.querySelectorAll('[role="tabpanel"]'));

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            tabs.forEach((item) => {
                const selected = item === tab;
                item.setAttribute('aria-selected', String(selected));
                item.tabIndex = selected ? 0 : -1;
            });
            panels.forEach((panel) => {
                panel.hidden = panel.id !== tab.getAttribute('aria-controls');
            });
        });
    });

    const questionPicker = document.getElementById('question-picker');
    if (questionPicker) {
        questionPicker.addEventListener('change', () => {
            document.querySelectorAll('.question-detail').forEach((detail) => {
                detail.hidden = detail.dataset.question !== questionPicker.value;
            });
        });
    }

    const responsePicker = document.getElementById('response-picker');
    if (responsePicker) {
        const responseDetails = Array.from(document.querySelectorAll('.individual-response'));
        const responsePosition = document.getElementById('response-position');
        const previousButton = document.getElementById('previous-response');
        const nextButton = document.getElementById('next-response');

        const showResponse = (index) => {
            responsePicker.value = String(index);
            responseDetails.forEach((detail) => {
                detail.hidden = detail.dataset.response !== String(index);
            });
            responsePosition.textContent = `${index + 1} / ${responseDetails.length}`;
            previousButton.disabled = index === 0;
            nextButton.disabled = index === responseDetails.length - 1;
        };

        responsePicker.addEventListener('change', () => showResponse(Number(responsePicker.value)));
        previousButton.addEventListener('click', () => showResponse(Number(responsePicker.value) - 1));
        nextButton.addEventListener('click', () => showResponse(Number(responsePicker.value) + 1));
        showResponse(0);
    }
</script>
</body>
</html>
