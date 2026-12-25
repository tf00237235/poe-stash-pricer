# PoE 倉庫計價器

Path of Exile / Path of Exile 2 倉庫頁計價工具。貼上倉庫資料後，自動比對 [poe.ninja](https://poe.ninja) 即時市場價格，計算總值，並提供排序與篩選。

## 功能

- **倉庫資料匯入**：手動貼上純文字清單或官方倉庫 JSON 格式，PoE1、PoE2 皆支援
- **即時價格比對**：自動抓取 poe.ninja 的 item-overview、currency-overview、exchange-overview，依聯盟快取（PoE1 15 分鐘 / PoE2 1 小時）
- **自動計算總價**：選擇倉庫匯入後，依目前篩選條件即時算出總 Chaos / Divine 價值
- **可切換排序**：點擊欄位標題依名稱、類別、數量、單價、總價切換升冪 / 降冪
- **篩選器**：名稱搜尋、類別、稀有度、最低總價、只顯示有比對到價格的物品
- **PoE1 官方 OAuth 自動同步**（進階，詳見下方）：架構已完成，待 GGG 重新開放第三方應用程式申請後即可啟用

## 技術架構

| 層級 | 技術 |
|------|------|
| 後端 | Laravel 13 / PHP 8.3 |
| 前端 | Alpine.js / Tailwind CSS 4 |
| 建置 | Vite |
| 資料庫 | SQLite |
| 價格資料 | poe.ninja Economy API（公開，不需認證） |
| 倉庫資料（選用） | PoE 官方 OAuth API（僅 PoE1） |

## 安裝

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate

php artisan migrate
npm run build
```

## 開發

```bash
php artisan serve
```

Windows 環境可用 `.claude/launch.json` 設定的開發伺服器啟動方式。

## 使用方式

1. 選擇遊戲版本（PoE1 / PoE2）與聯盟 / 賽季
2. 選擇貼上格式：
   - **純文字清單**：每行一項，例如 `20x Chaos Orb`、`Headhunter`、`Divine Orb x3`（沒寫數量預設為 1）
   - **官方 JSON**：符合 GGG 官方倉庫物品結構（`items` 陣列），可從已登入帳號的瀏覽器開發者工具複製（表單內有完整步驟說明）
3. 送出後即可在右側檢視器查看比對結果、排序、篩選，並查看篩選後的總價
4. 之後可對同一筆匯入按「重新計價」，用最新的 poe.ninja 價格重新計算，不需重新貼上資料

## 連結 PoE 帳號（PoE1 自動同步）

GGG 官方目前**關閉第三方 OAuth 應用程式新申請**，且 **PoE2 尚無官方倉庫 API**，因此自動同步功能暫時無法使用，請改用上述手動貼上匯入。

相關程式碼（授權流程、token 存取/刷新、呼叫官方倉庫 API）已依[官方文件](https://www.pathofexile.com/developer/docs/authorization)完整實作。日後若你取得官方核准的憑證，只需在 `.env` 填入：

```
POE_CLIENT_ID=
POE_CLIENT_SECRET=
POE_REDIRECT_URI=
```

即可直接使用「連結 PoE 帳號」功能，不需修改任何程式碼。

## 專案結構

```
app/
├── Enums/GameVersion.php          # poe1 / poe2
├── Http/Controllers/
│   ├── Api/                       # 聯盟清單、匯入項目 JSON API
│   ├── Poe/OAuthController.php    # PoE OAuth 連結與同步（PoE1）
│   ├── HomeController.php
│   └── StashImportController.php  # 手動貼上匯入、重新計價、刪除
├── Models/                        # StashImport, StashItem, PoeOauthToken
└── Services/
    ├── PoeNinja/                  # poe.ninja 價格抓取、正規化、快取
    ├── Stash/                     # 倉庫資料解析（文字 / 官方 JSON）與計價比對
    └── Poe/                       # PoE OAuth 流程與官方倉庫 API 呼叫
resources/
├── views/                         # Blade 模板
├── js/app.js                      # Alpine.js 排序 / 篩選 / 匯入表單邏輯
└── css/app.css                    # Tailwind CSS
database/migrations/               # stash_imports、stash_items、poe_oauth_tokens
```

## 價格比對方式

物品優先以**名稱**比對，貨幣類物品（無名稱、僅有 `typeLine`）會用 typeLine 比對；一般白/藍/黃裝則透過 poe.ninja 的 BaseType 類別比對基礎價格。稀有裝備的個別詞綴價值 poe.ninja 本身不提供批量估價，會標示為「未比對」而非亂猜價格。

## 免責聲明

本專案與 Grinding Gear Games、poe.ninja 皆無關聯，純屬個人使用的第三方工具。
