<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use BOA\Hub\ProgramSaver;
use Carbon\CarbonImmutable as Carbon;

// コマンドライン引数からバージョンを取得（デフォルトは v3）
$version = $argv[1] ?? 'v3';
$day_specified = ($argc == 3 && $argv[2] == 'True');

// コマンドライン引数から日付を取得（デフォルトは 昨日）
$date = Carbon::yesterday('Asia/Tokyo');
if ($day_specified) {
    $date = new Carbon(file_get_contents("docs/{$version}/recorded_day_no_odds_no_expect.json"))->timezone('Asia/Tokyo');
    $date = $date->subDay();
    if ($date->isBefore(Carbon::parse('2016-01-01'))) {
        exit;
    }
}

$directoryName = $date->format('Y');
$fileName = $date->format('Ymd');

$programsJson = file_get_contents("https://boatraceopenapi.github.io/programs/{$version}/{$directoryName}/{$fileName}.json");
$tmp = json_decode($programsJson, true);
$programs = ($day_specified ? $tmp['programs'] : $tmp['today']['programs']) ?? [];
if (count($programs) == 0) {
    exit(1);
}
$previewsJson = file_get_contents("https://boatraceopenapi.github.io/previews/{$version}/{$directoryName}/{$fileName}.json");
$previews = json_decode($previewsJson, true)['previews'] ?? [];
if (count($previews) == 0) {
    exit(1);
}

$resultsJson = file_get_contents("https://boatraceopenapi.github.io/results/{$version}/{$directoryName}/{$fileName}.json");
$results = json_decode($resultsJson, true)['results'] ?? [];
if (count($results) == 0) {
    exit(1);
}

$newPrograms = array_map(function ($program) use ($previews, $results) {
    $program['preview'] = array_find(
        $previews,
        fn($preview) =>
        $preview['stadium_number'] === $program['stadium_number']
        && $preview['number'] === $program['number']
    );

    $program['result'] = array_find(
        $results,
        fn($result) =>
        $result['stadium_number'] === $program['stadium_number']
        && $result['number'] === $program['number']
    );

    return $program;
}, $programs);


// 出走表データが取得できなかった場合は処理終了
if (empty($newPrograms ?? [])) {
    exit;
}

// 出走表データを JSON ファイルとして保存
// 日付付きの JSON ファイルとして保存（例: docs/v3/2026/20260322.json）
// 最新データとして today.json にも保存
$saver = new ProgramSaver();
$saver->save($newPrograms, "docs/{$version}/{$directoryName}/{$fileName}.json");
if ($day_specified) {
    file_put_contents("docs/{$version}/recorded_day_no_odds_no_expect.json", $date->toDateString());
} else {
    $saver->save($newPrograms, "docs/{$version}/yesterday.json");
}
