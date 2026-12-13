# カフェのモバイルオーダーアプリ テーブル定義書

## products(商品)

| カラム名     | データ型              | 制約                        | 　説明                                        |
| :----------- | :-------------------- | :-------------------------- | :-------------------------------------------- |
| id           | BIGINT                | PRIMARY KEY, AUTO_INCREMENT | 商品を1件ずつ区別する番号                     |
| name         | VARCHAR(50)           | NOT NULL                    | 商品の名前                                    |
| price        | INT                   | NOT NULL                    | 商品の値段（円）                              |
| description  | VARCHAR(100)          | -                           | 商品の短い説明                                |
| category     | ENUM('drink', 'food') | NOT NULL                    | 商品の区分                                    |
| is_available | BOOLEAN               | NOT NULL, DEFAULT true      | その日売れるかどうか。売り切れたらfalseにする |
| created_at   | TIMESTAMP             | -                           | 登録した日時                                  |
| updated_at   | TIMESTAMP             | -                           | 最後に書き換えた日時                          |

## order_items(注文明細)

| カラム名   | データ型  | 制約                        | 説明                                  |
| :--------- | :-------- | :-------------------------- | :------------------------------------ |
| id         | BIGINT    | PRIMARY KEY, AUTO_INCREMENT | 注文明細を1件ずつ区別する番号         |
| order_id   | BIGINT    | NOT NULL, FOREIGN KEY       | どの注文の明細か                      |
| product_id | BIGINT    | NOT NULL, FOREIGN KEY       | どの商品か                            |
| quantity   | INT       | NOT NULL                    | 個数                                  |
| unit_price | INT       | NOT NULL                    | 注文した時のその商品1つ分の値段（円） |
| created_at | TIMESTAMP | -                           | 注文した日時                          |
| updated_at | TIMESTAMP | -                           | 最後に書き換えた日時                  |

- 個数の上限は10個だが、INTでは表せない。この決め事は入力チェック表が持つ。
- 注文時点の値段を記録に残すため、productsテーブルのpriceとは別にunit_priceを持つ。

## orders(注文)

| カラム名     | データ型    | 制約                        | 　説明                    |
| :----------- | :---------- | :-------------------------- | :------------------------ |
| id           | BIGINT      | PRIMARY KEY, AUTO_INCREMENT | 注文を1件ずつ区別する番号 |
| order_number | VARCHAR(6)  | NOT NULL, UNIQUE            | 6桁の注文番号             |
| total_amount | INT         | NOT NULL                    | 合計金額（円）            |
| status       | VARCHAR(20) | NOT NULL                    | 受け取りの状態            |
| orderd_at    | DATETIME    | NOT NULL                    | 注文を受けた日時          |
| created_at   | TIMESTAMP   | -                           | 登録した日時              |
| updated_at   | TIMESTAMP   | -                           | 最後に書き換えた日時      |

- 注文時点の値段を記録に残すため、productsテーブルのpriceとは別にtotal_amountを持つ。
