@extends('layouts.app')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-[380px_1fr] gap-6 items-start">
    {{-- Left column: import form + oauth + history --}}
    <div class="space-y-6">
        <div class="rounded-lg border border-white/10 bg-white/5 p-4" x-data="importForm()">
            <h2 class="text-sm font-semibold text-amber-300 mb-3">手動貼上匯入</h2>
            <form method="POST" action="{{ route('imports.store') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="game" x-model="game">

                <div>
                    <label class="block text-xs text-white/60 mb-1">遊戲版本</label>
                    <select class="w-full rounded bg-black/30 border border-white/10 px-2 py-1.5 text-sm"
                            x-model="game" @change="league = ''; refreshLeagues()">
                        <option value="poe1">Path of Exile</option>
                        <option value="poe2">Path of Exile 2</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs text-white/60 mb-1">
                        聯盟 / 賽季
                        <span x-show="loadingLeagues" class="text-white/40">載入中…</span>
                    </label>
                    <input list="league-options" name="league" x-model="league"
                           class="w-full rounded bg-black/30 border border-white/10 px-2 py-1.5 text-sm"
                           placeholder="例如 Standard" required>
                    <datalist id="league-options">
                        <template x-for="l in leagueOptions" :key="l.id">
                            <option :value="l.id" x-text="l.name"></option>
                        </template>
                    </datalist>
                </div>

                <div>
                    <label class="block text-xs text-white/60 mb-1">標籤（選填）</label>
                    <input type="text" name="label"
                           class="w-full rounded bg-black/30 border border-white/10 px-2 py-1.5 text-sm"
                           placeholder="例如：主倉庫 Tab 1-3">
                </div>

                <div>
                    <label class="block text-xs text-white/60 mb-1">貼上格式</label>
                    <div class="flex gap-4 text-sm">
                        <label class="inline-flex items-center gap-1">
                            <input type="radio" name="mode" value="text" x-model="mode"> 純文字清單
                        </label>
                        <label class="inline-flex items-center gap-1">
                            <input type="radio" name="mode" value="json" x-model="mode"> 官方 JSON
                        </label>
                    </div>
                </div>

                <details class="rounded border border-white/10 bg-black/20 px-3 py-2 text-xs text-white/60">
                    <summary class="cursor-pointer select-none font-medium text-white/70">
                        不知道怎麼取得資料？點這裡看說明
                    </summary>
                    <div class="mt-2 space-y-3 leading-relaxed">
                        <div>
                            <p class="font-medium text-white/70">純文字清單</p>
                            <p>每行一個物品，支援以下寫法（不分大小寫）：</p>
                            <ul class="list-disc pl-4 space-y-0.5">
                                <li><code class="text-white/80">20x Chaos Orb</code> 或 <code class="text-white/80">Chaos Orb x20</code></li>
                                <li><code class="text-white/80">Headhunter</code>（沒寫數量預設為 1）</li>
                                <li>以 <code class="text-white/80">#</code> 開頭的行會被當成註解忽略</li>
                            </ul>
                            <p class="mt-1 text-white/40">
                                適合快速手動輸入少量物品；因為沒有連結數、寶石等級等細節，比對準確度較低，
                                只能靠名稱完全相符來找價格。
                            </p>
                        </div>
                        <div>
                            <p class="font-medium text-white/70">官方 JSON（推薦，比對較準確）</p>
                            <p>格式需符合 GGG 官方倉庫物品結構（<code class="text-white/80">items</code> 陣列）。取得方式：</p>
                            <ol class="list-decimal pl-4 space-y-0.5">
                                <li>用瀏覽器登入 <code class="text-white/80">pathofexile.com</code>，開啟「道具庫 / 帳號」頁面並切換到要匯入的倉庫頁</li>
                                <li>按 <code class="text-white/80">F12</code> 開啟開發者工具，切到 <span class="text-white/80">Network（網路）</span> 分頁，篩選 <span class="text-white/80">Fetch/XHR</span></li>
                                <li>重新整理頁面，或再點一次該倉庫頁分頁，找到網址包含 <code class="text-white/80">stash</code> 的請求</li>
                                <li>點開該請求 → <span class="text-white/80">Response</span>（回應），全選並複製完整 JSON 內容</li>
                                <li>貼到下方文字框，選擇上方「官方 JSON」後送出</li>
                            </ol>
                            <p class="mt-1 text-white/40">
                                日後若你申請到官方 OAuth 憑證，左側下方「連結 PoE 帳號」會自動用同一種格式匯入，不需要再手動複製。
                            </p>
                        </div>
                    </div>
                </details>

                <div>
                    <textarea name="payload" rows="8" required
                              class="w-full rounded bg-black/30 border border-white/10 px-2 py-1.5 text-sm font-mono"
                              :placeholder="mode === 'json'
                                  ? '貼上 GET /stash/{league}/{id} 回傳的 JSON（{\'items\': [...]})'
                                  : '每行一項，例如：\n20x Chaos Orb\nHeadhunter\nDivine Orb x3'"></textarea>
                    <p class="mt-1 text-[11px] text-white/40">
                        JSON 格式需符合官方倉庫 API 的物品結構（items 陣列），可從已登入帳號的瀏覽器開發者工具複製，詳見上方說明。
                    </p>
                </div>

                <button type="submit"
                        class="w-full rounded bg-amber-600 hover:bg-amber-500 text-black font-semibold text-sm py-2">
                    匯入並計價
                </button>
            </form>
        </div>

        <div class="rounded-lg border border-white/10 bg-white/5 p-4">
            <h2 class="text-sm font-semibold text-amber-300 mb-2">連結 PoE 帳號（自動同步，PoE1 限定）</h2>

            @if (!$oauthConfigured)
                <p class="text-xs text-white/50 leading-relaxed">
                    尚未設定 OAuth 憑證（<code class="text-white/70">POE_CLIENT_ID</code>）。
                    GGG 官方目前關閉新 OAuth 應用程式申請，且 PoE2 尚無官方倉庫 API，
                    因此此功能暫時無法使用，請改用左側「手動貼上匯入」。
                    一旦你取得官方核准的憑證，填入 <code class="text-white/70">.env</code> 即可直接使用，不需要修改程式。
                </p>
            @else
                <p class="text-xs text-white/50 mb-2">已連結帳號：{{ $poeAccountName ?? '（未知）' }}</p>
                <a href="{{ route('poe.connect') }}" class="text-xs underline text-amber-300">重新連結 / 連結帳號</a>

                <div class="mt-3 space-y-2" x-data="oauthSync()">
                    <input type="text" x-model="league" placeholder="聯盟名稱"
                           class="w-full rounded bg-black/30 border border-white/10 px-2 py-1.5 text-sm">
                    <button type="button" @click="loadStashes()"
                            class="w-full rounded border border-white/15 text-sm py-1.5"
                            x-text="loading ? '載入中…' : '載入倉庫頁列表'"></button>

                    <template x-if="stashes.length">
                        <form method="POST" action="{{ route('poe.sync') }}" class="space-y-2">
                            @csrf
                            <input type="hidden" name="league" :value="league">
                            <div class="max-h-40 overflow-y-auto space-y-1 text-sm">
                                <template x-for="s in stashes" :key="s.id">
                                    <label class="flex items-center gap-2">
                                        <input type="checkbox" name="stash_ids[]" :value="s.id" @change="toggle(s.id)">
                                        <span x-text="s.name"></span>
                                    </label>
                                </template>
                            </div>
                            <button type="submit" class="w-full rounded bg-amber-600 text-black text-sm py-1.5">
                                匯入選取的倉庫頁
                            </button>
                        </form>
                    </template>
                </div>
            @endif
        </div>

        <div class="rounded-lg border border-white/10 bg-white/5 p-4">
            <h2 class="text-sm font-semibold text-amber-300 mb-3">匯入紀錄</h2>

            @if ($imports->isEmpty())
                <p class="text-xs text-white/40">尚未有任何匯入。</p>
            @else
                <ul class="space-y-2">
                    @foreach ($imports as $import)
                        <li class="rounded border {{ $selected?->id === $import->id ? 'border-amber-500/60 bg-amber-500/5' : 'border-white/10' }} p-2">
                            <div class="flex items-center justify-between gap-2">
                                <button type="button" @click="loadImport({{ $import->id }})"
                                        class="text-left text-sm text-white/90 hover:text-amber-300 truncate">
                                    {{ $import->label }}
                                </button>
                                <span class="text-[10px] uppercase text-white/40">{{ $import->game }}</span>
                            </div>
                            <div class="mt-1 flex items-center justify-between text-[11px] text-white/50">
                                <span>{{ $import->league }} · {{ $import->item_count }} 項</span>
                                <span>{{ number_format((float) $import->total_chaos_value, 0) }} c</span>
                            </div>
                            <div class="mt-2 flex gap-2">
                                <form method="POST" action="{{ route('imports.reprice', $import) }}">
                                    @csrf
                                    <button class="text-[11px] underline text-white/50 hover:text-amber-300">重新計價</button>
                                </form>
                                <form method="POST" action="{{ route('imports.destroy', $import) }}"
                                      onsubmit="return confirm('確定要刪除這筆匯入嗎？');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-[11px] underline text-white/50 hover:text-rose-400">刪除</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    {{-- Right column: viewer --}}
    <div x-data="stashViewer(@js($selected), @js($selected?->items ?? []))">
        <template x-if="!importData">
            <div class="rounded-lg border border-dashed border-white/15 p-10 text-center text-white/40">
                尚未選擇倉庫匯入。請先在左側匯入一筆資料。
            </div>
        </template>

        <template x-if="importData">
            <div class="space-y-4">
                <div class="rounded-lg border border-white/10 bg-white/5 p-4">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="text-base font-semibold" x-text="importData.label"></h2>
                        <span class="text-xs text-white/40" x-text="importData.league"></span>
                    </div>
                    <div class="mt-3 grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                        <div class="rounded bg-black/30 p-2">
                            <div class="text-[11px] text-white/40">物品數</div>
                            <div class="font-semibold" x-text="items.length"></div>
                        </div>
                        <div class="rounded bg-black/30 p-2">
                            <div class="text-[11px] text-white/40">已比對價格</div>
                            <div class="font-semibold" x-text="`${matchedCount} / ${items.length}`"></div>
                        </div>
                        <div class="rounded bg-black/30 p-2">
                            <div class="text-[11px] text-white/40">篩選後總價 (c)</div>
                            <div class="font-semibold text-amber-300" x-text="fmt(filteredChaosTotal)"></div>
                        </div>
                        <div class="rounded bg-black/30 p-2">
                            <div class="text-[11px] text-white/40">篩選後總價 (divine)</div>
                            <div class="font-semibold text-amber-300" x-text="fmt(filteredDivineTotal, 2)"></div>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border border-white/10 bg-white/5 p-4">
                    <div class="flex flex-wrap gap-2 items-center">
                        <input type="text" x-model="search" placeholder="搜尋名稱…"
                               class="rounded bg-black/30 border border-white/10 px-2 py-1.5 text-sm flex-1 min-w-[140px]">

                        <select x-model="categoryFilter" class="rounded bg-black/30 border border-white/10 px-2 py-1.5 text-sm">
                            <option value="all">全部類別</option>
                            <template x-for="c in categories" :key="c">
                                <option :value="c" x-text="prettyCategory(c)"></option>
                            </template>
                        </select>

                        <select x-model="rarityFilter" class="rounded bg-black/30 border border-white/10 px-2 py-1.5 text-sm">
                            <option value="all">全部稀有度</option>
                            <template x-for="r in rarities" :key="r">
                                <option :value="r" x-text="r"></option>
                            </template>
                        </select>

                        <input type="number" x-model.number="minValue" placeholder="最低總價(c)"
                               class="w-32 rounded bg-black/30 border border-white/10 px-2 py-1.5 text-sm">

                        <label class="inline-flex items-center gap-1 text-sm text-white/70">
                            <input type="checkbox" x-model="onlyMatched"> 只顯示有價格
                        </label>

                        <button type="button" @click="resetFilters()" class="text-xs underline text-white/50">清除篩選</button>
                    </div>
                </div>

                <div class="rounded-lg border border-white/10 bg-white/5 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-white/10 text-left text-white/50 select-none">
                                <th class="px-3 py-2 w-10"></th>
                                <th class="px-3 py-2 cursor-pointer" @click="setSort('name')">
                                    名稱 <span x-text="sortIndicator('name')"></span>
                                </th>
                                <th class="px-3 py-2 cursor-pointer" @click="setSort('category')">
                                    類別 <span x-text="sortIndicator('category')"></span>
                                </th>
                                <th class="px-3 py-2 cursor-pointer text-right" @click="setSort('quantity')">
                                    數量 <span x-text="sortIndicator('quantity')"></span>
                                </th>
                                <th class="px-3 py-2 cursor-pointer text-right" @click="setSort('unit_chaos_value')">
                                    單價(c) <span x-text="sortIndicator('unit_chaos_value')"></span>
                                </th>
                                <th class="px-3 py-2 cursor-pointer text-right" @click="setSort('total_chaos_value')">
                                    總價(c) <span x-text="sortIndicator('total_chaos_value')"></span>
                                </th>
                                <th class="px-3 py-2 cursor-pointer text-right" @click="setSort('total_divine_value')">
                                    總價(div) <span x-text="sortIndicator('total_divine_value')"></span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="item in pageItems" :key="item.id">
                                <tr class="border-b border-white/5 hover:bg-white/5">
                                    <td class="px-3 py-1.5">
                                        <img x-show="item.icon" :src="item.icon" class="w-7 h-7 object-contain">
                                    </td>
                                    <td class="px-3 py-1.5">
                                        <div x-text="item.name || item.type_line"></div>
                                        <div class="text-[11px] text-white/35" x-show="item.name && item.base_type" x-text="item.base_type"></div>
                                    </td>
                                    <td class="px-3 py-1.5 text-white/60" x-text="prettyCategory(item.category)"></td>
                                    <td class="px-3 py-1.5 text-right" x-text="item.quantity"></td>
                                    <td class="px-3 py-1.5 text-right" x-text="item.matched ? fmt(item.unit_chaos_value, 2) : '—'"></td>
                                    <td class="px-3 py-1.5 text-right font-medium"
                                        x-text="item.matched ? fmt(item.total_chaos_value) : '未比對'"></td>
                                    <td class="px-3 py-1.5 text-right text-white/60"
                                        x-text="item.matched ? fmt(item.total_divine_value, 3) : '—'"></td>
                                </tr>
                            </template>

                            <tr x-show="pageItems.length === 0">
                                <td colspan="7" class="px-3 py-6 text-center text-white/40">沒有符合篩選條件的物品。</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between text-sm" x-show="totalPages > 1">
                    <button type="button" class="rounded border border-white/15 px-3 py-1 disabled:opacity-30"
                            :disabled="page <= 1" @click="page--">上一頁</button>
                    <span class="text-white/50" x-text="`第 ${page} / ${totalPages} 頁（共 ${filteredItems.length} 項）`"></span>
                    <button type="button" class="rounded border border-white/15 px-3 py-1 disabled:opacity-30"
                            :disabled="page >= totalPages" @click="page++">下一頁</button>
                </div>
            </div>
        </template>
    </div>
</div>
@endsection
