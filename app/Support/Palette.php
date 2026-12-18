<?php

namespace App\Support;

/**
 * 画面の色。タイムライン（posts.index）と詳細画面（posts.show）で同じ色を使うために、1か所にまとめる。
 */
class Palette
{
    private const AVATAR = [
        ['#5B8DEF', '#3F5FD0'],
        ['#E8A23D', '#C97F1B'],
        ['#34B58B', '#1E8A6E'],
        ['#E05252', '#B93245'],
        ['#8E6AE0', '#6748BE'],
        ['#3FB0C9', '#2884A5'],
        ['#F2865C', '#DB5A34'],
        ['#6D7BE0', '#4A55C2'],
        ['#8FAE3E', '#6C8A26'],
        ['#31B183', '#188064'],
        ['#7C93B5', '#56718F'],
        ['#F7A934', '#E8721F'],
        ['#EF6A6A', '#CE3A50'],
        ['#9B6CE8', '#6E48C9'],
        ['#E45FA3', '#C13A85'],
        ['#B58A5C', '#8F653A'],
        ['#55A8E2', '#3380BC'],
        ['#4E9E8E', '#2F7A6B'],
    ];

    private const TOPIC = [
        'お知らせ' => ['#FFF3DC', '#8A5714'],
        '技術メモ' => ['#E8F1FD', '#2F5AA8'],
        '雑記' => ['#F0F1F3', '#57606A'],
    ];

    private const TOPIC_DEFAULT = ['#F0F1F3', '#57606A'];

    /** アイコンの色（グラデーションの2色）。登録した名前から決まる（crc32 % 色の数）。 */
    public static function avatar(string $name): array
    {
        return self::AVATAR[crc32($name) % count(self::AVATAR)];
    }

    /** カテゴリーのラベルの色（[背景色, 文字色]）。知らないカテゴリーは灰色。 */
    public static function topic(string $categoryName): array
    {
        return self::TOPIC[$categoryName] ?? self::TOPIC_DEFAULT;
    }
}
