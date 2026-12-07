<?php

namespace App\Services\Csv;

/**---------------------------------------------
 * CSV読み込みクラス
 * ---------------------------------------------
 * - CSVファイルのI/O専用
 * - ヘッダー検証やデータ変換は呼び出し側で行う
 */
class CsvReader
{
    public function __construct(
        private string $delimiter = ',',
        private readonly string $enclosure = '"',
        private readonly string $escape = '\\',
    ) {
        //
    }

    /**
     * CSVファイルを配列として読み込む
     *
     * - Shift-JIS / UTF-8 BOM 付きも自動で UTF-8 に変換する
     *   （Excelで保存したCSVに対応するため）
     */
    public function execute(string $path): array
    {
        if (!\file_exists($path)) {
            throw new \RuntimeException("Csvファイルが存在しません: {$path}");
        }

        $content = \file_get_contents($path);

        if ($content === false) {
            throw new \RuntimeException("Csvを開けません: {$path}");
        }

        // BOM 除去（UTF-8 BOM: EF BB BF）
        if (\str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = \substr($content, 3);
        }

        // UTF-8 として無効なバイト列が含まれていれば Shift-JIS として変換する
        // mb_detect_encoding は Shift-JIS を UTF-8 と誤判定しやすいため使用しない
        if (!\mb_check_encoding($content, 'UTF-8')) {
            $content = \mb_convert_encoding($content, 'UTF-8', 'SJIS-win');
        }

        // 区切り文字をヘッダー行から自動検出する（タブ区切り Excel CSV に対応）
        $firstLine = \strtok($content, "\n");
        if ($this->delimiter === ',' && \str_contains($firstLine, "\t") && !\str_contains($firstLine, ',')) {
            $this->delimiter = "\t";
        }

        // 一時ファイルに書き出して fgetcsv でパースする
        $tmp = \tmpfile();

        if (!$tmp) {
            throw new \RuntimeException("一時ファイルを作成できません");
        }

        try {
            \fwrite($tmp, $content);
            \rewind($tmp);

            $rows = [];

            while (($data = \fgetcsv($tmp, 0, $this->delimiter, $this->enclosure, $this->escape)) !== false) {
                $rows[] = $data;
            }

            return $rows;
        } finally {
            \fclose($tmp);
        }
    }
}
