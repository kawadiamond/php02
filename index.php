<?php
// index.php - Vulnerability Intelligence Hub (PHP / MySQL対応版)
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Vulnerability Intelligence Hub (PHP)</title>
<style>
  :root {
    --bg: #0b1120;
    --panel: #111827;
    --card: #172033;
    --border: #263248;
    --text: #e2e8f0;
    --muted: #94a3b8;
    --accent: #38bdf8;
    --critical: #ef4444;
    --high: #f97316;
    --medium: #eab308;
    --info: #3b82f6;
    --green: #10b981;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Hiragino Kaku Gothic ProN", Meiryo, sans-serif;
    background: var(--bg);
    color: var(--text);
    display: flex;
    min-height: 100vh;
    font-size: 14px;
  }
  /* サイドバー */
  aside {
    width: 270px;
    background: var(--panel);
    border-right: 1px solid var(--border);
    padding: 18px 14px;
    display: flex;
    flex-direction: column;
    gap: 16px;
    flex-shrink: 0;
  }
  .brand { font-size: 16px; font-weight: 700; color: var(--accent); display: flex; align-items: center; gap: 8px; }
  .brand small { font-size: 11px; color: var(--muted); font-weight: 400; display: block; }
  .nav-group-title { font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: var(--muted); margin-bottom: 6px; padding-left: 6px; }
  .nav-btn {
    width: 100%; text-align: left; background: transparent; border: 1px solid transparent;
    color: var(--text); padding: 8px 10px; border-radius: 6px; cursor: pointer;
    display: flex; justify-content: space-between; align-items: center; font-size: 13px;
  }
  .nav-btn:hover { background: rgba(56,189,248,.08); }
  .nav-btn.active { background: rgba(56,189,248,.16); border-color: rgba(56,189,248,.4); color: #fff; font-weight: 600; }
  .badge-count { background: #1e293b; color: var(--muted); font-size: 11px; padding: 2px 7px; border-radius: 99px; }
  .site-row { display: flex; align-items: center; gap: 4px; margin-bottom: 2px; }
  .site-del {
    background: transparent; border: none; color: #64748b; cursor: pointer; padding: 4px 6px; border-radius: 4px; font-size: 12px;
  }
  .site-del:hover { color: var(--critical); background: rgba(239,68,68,.12); }
  .status-dot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; margin-right: 6px; background: #475569; }
  .status-dot.ok { background: var(--green); }
  .status-dot.err { background: var(--critical); }

  /* メイン領域 */
  main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
  header {
    background: var(--panel);
    border-bottom: 1px solid var(--border);
    padding: 12px 20px;
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 10;
  }
  .controls { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
  input[type="text"], select, textarea {
    background: #0f172a; border: 1px solid var(--border); color: var(--text);
    padding: 7px 10px; border-radius: 6px; font-size: 13px;
  }
  input[type="text"]:focus, select:focus, textarea:focus { outline: none; border-color: var(--accent); }
  .btn {
    background: #1e293b; border: 1px solid var(--border); color: var(--text);
    padding: 7px 12px; border-radius: 6px; cursor: pointer; font-size: 13px;
    display: inline-flex; align-items: center; gap: 5px; transition: .15s;
  }
  .btn:hover { background: #293548; }
  .btn-primary { background: #0284c7; border-color: #0ea5e9; color: #fff; font-weight: 600; }
  .btn-primary:hover { background: #0369a1; }
  .btn-danger { background: rgba(239,68,68,.15); border-color: rgba(239,68,68,.5); color: #fca5a5; }
  .btn-danger:hover { background: rgba(239,68,68,.28); }
  .btn-sm { padding: 4px 9px; font-size: 12px; }

  .content { padding: 18px 22px; max-width: 1100px; width: 100%; }
  .meta-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; color: var(--muted); font-size: 12px; }

  /* 記事カード */
  .card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 15px 18px;
    margin-bottom: 12px;
    transition: transform .15s, border-color .15s;
  }
  .card:hover { border-color: #3b4c6b; }
  .card.read { opacity: 0.72; }
  .card.pinned-critical {
    border: 2px solid var(--critical);
    background: linear-gradient(135deg, rgba(239,68,68,.14), var(--card) 55%);
    box-shadow: 0 0 18px rgba(239,68,68,.22);
    animation: pulseBorder 2.2s infinite;
  }
  @keyframes pulseBorder {
    0%, 100% { box-shadow: 0 0 10px rgba(239,68,68,.2); }
    50% { box-shadow: 0 0 22px rgba(239,68,68,.45); }
  }
  .card-top { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 8px; font-size: 12px; }
  .sev { padding: 2px 8px; border-radius: 4px; font-weight: 700; font-size: 11px; letter-spacing: .04em; }
  .sev-CRITICAL { background: var(--critical); color: #fff; }
  .sev-HIGH { background: var(--high); color: #fff; }
  .sev-MEDIUM { background: var(--medium); color: #0f172a; }
  .sev-INFO { background: var(--info); color: #fff; }
  .pill-pin { background: rgba(239,68,68,.25); color: #fecaca; border: 1px solid var(--critical); padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; }
  .pill-new { background: var(--green); color: #06281e; padding: 2px 7px; border-radius: 4px; font-size: 11px; font-weight: 700; }
  .pill-read { background: #1e293b; color: #94a3b8; padding: 2px 7px; border-radius: 4px; font-size: 11px; }
  .card-title { font-size: 16px; font-weight: 700; margin-bottom: 6px; cursor: pointer; color: #f8fafc; line-height: 1.4; }
  .card-title:hover { color: var(--accent); text-decoration: underline; }
  .card-summary { color: #cbd5e1; font-size: 13px; line-height: 1.55; margin-bottom: 10px; }
  .cve-list { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; }
  .cve-tag {
    background: rgba(56,189,248,.14); color: var(--accent); border: 1px solid rgba(56,189,248,.35);
    padding: 2px 7px; border-radius: 4px; font-size: 11px; text-decoration: none; font-family: monospace;
  }
  .cve-tag:hover { background: rgba(56,189,248,.28); }
  .card-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
  .memo-box { margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--border); }
  .memo-box textarea { width: 100%; min-height: 60px; margin-bottom: 6px; }

  /* モーダル */
  .modal-bg {
    position: fixed; inset: 0; background: rgba(2,6,23,.75);
    display: none; align-items: center; justify-content: center; z-index: 50; padding: 16px;
  }
  .modal-bg.open { display: flex; }
  .modal {
    background: var(--panel); border: 1px solid var(--border); border-radius: 12px;
    width: 100%; max-width: 560px; padding: 20px; max-height: 90vh; overflow-y: auto;
  }
  .modal h3 { margin-bottom: 14px; font-size: 16px; }
  .form-group { margin-bottom: 12px; }
  .form-group label { display: block; font-size: 12px; color: var(--muted); margin-bottom: 4px; }
  .form-group input { width: 100%; }

  /* トースト */
  #toast {
    position: fixed; bottom: 20px; right: 20px; background: #1e293b; border: 1px solid var(--accent);
    color: #fff; padding: 11px 16px; border-radius: 8px; font-size: 13px;
    box-shadow: 0 8px 24px rgba(0,0,0,.45); opacity: 0; pointer-events: none; transition: .25s; z-index: 100;
  }
  #toast.show { opacity: 1; }
  .empty { text-align: center; padding: 50px 20px; color: var(--muted); border: 1px dashed var(--border); border-radius: 10px; }
</style>
</head>
<body>

<aside>
  <div class="brand">
    🛡️ Vuln Hub
    <small>PHP / MySQL Edition</small>
  </div>

  <div>
    <div class="nav-group-title">ビュー</div>
    <button class="nav-btn active" id="navAll" onclick="setView('all')">
      <span>📡 すべての情報</span>
      <span class="badge-count" id="countAll">0</span>
    </button>
    <button class="nav-btn" id="navClips" onclick="setView('clips')">
      <span>📌 クリップ一覧</span>
      <span class="badge-count" id="countClips">0</span>
    </button>
  </div>

  <div style="flex:1; overflow-y:auto;">
    <div class="nav-group-title" style="display:flex; justify-content:space-between; align-items:center;">
      <span>登録サイト (RSS)</span>
      <button class="btn btn-sm" onclick="openSiteModal()">＋ 追加</button>
    </div>
    <div id="siteList"></div>
  </div>

  <div style="border-top:1px solid var(--border); padding-top:12px;">
    <div class="nav-group-title">自動更新</div>
    <select id="autoRefreshSelect" onchange="setupAutoRefresh()" style="width:100%;">
      <option value="0">自動更新: OFF</option>
      <option value="300000" selected>自動更新: 5分ごと</option>
      <option value="900000">自動更新: 15分ごと</option>
    </select>
  </div>
</aside>

<main>
  <header>
    <div class="controls">
      <input type="text" id="searchInput" placeholder="キーワード・CVE検索..." oninput="render()" style="width:220px;">
      <select id="sevFilter" onchange="render()">
        <option value="ALL">深刻度: すべて</option>
        <option value="CRITICAL">CRITICAL のみ</option>
        <option value="HIGH">HIGH 以上</option>
      </select>
    </div>
    <div class="controls">
      <button class="btn btn-danger" onclick="injectTestCritical()">🚨 Critical発生テスト</button>
      <button class="btn" onclick="injectTestNormal()">✨ 新着テスト</button>
      <button class="btn btn-primary" id="refreshBtn" onclick="fetchFeeds(true)">🔄 今すぐ更新</button>
    </div>
  </header>

  <div class="content">
    <div class="meta-bar">
      <span id="viewTitle">すべての脆弱性情報</span>
      <span id="lastUpdated">取得中...</span>
    </div>
    <div id="articleList"></div>
  </div>
</main>

<!-- サイト登録モーダル -->
<div class="modal-bg" id="siteModal">
  <div class="modal">
    <h3>＋ 監視サイト（RSS）を登録</h3>
    <div class="form-group">
      <label>サイト名</label>
      <input type="text" id="newSiteName" placeholder="例: BleepingComputer">
    </div>
    <div class="form-group">
      <label>サイトURL（ブックマーク用）</label>
      <input type="text" id="newSiteUrl" placeholder="https://www.bleepingcomputer.com/">
    </div>
    <div class="form-group">
      <label>RSS / Atom / RDF URL</label>
      <input type="text" id="newSiteRss" placeholder="https://www.bleepingcomputer.com/feed/">
    </div>
    <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:16px;">
      <button class="btn" onclick="closeModal('siteModal')">キャンセル</button>
      <button class="btn btn-primary" onclick="addSite()">登録して取得</button>
    </div>
  </div>
</div>

<!-- 記事詳細モーダル -->
<div class="modal-bg" id="detailModal">
  <div class="modal" style="max-width:660px;">
    <div id="detailBody"></div>
    <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:16px;">
      <button class="btn" onclick="closeModal('detailModal')">閉じる</button>
    </div>
  </div>
</div>

<div id="toast"></div>

<script>
const state = {
  sites: [],
  readIds: new Set(),
  clips: {},        // { id: { article, memo, clippedAt } }
  articles: [],
  newIds: new Set(),
  statuses: {},
  view: 'all',      // 'all' | 'clips' | 'site:<id>'
  autoTimer: null
};

async function init() {
  const res = await fetch('api.php?action=load');
  const json = await res.json();
  if (json.ok) {
    state.sites = json.data.sites || [];
    state.readIds = new Set(json.data.readIds || []);
    state.clips = json.data.clips || {};
  }
  renderSidebar();
  await fetchFeeds(false);
  setupAutoRefresh();
}

async function saveState() {
  await fetch('api.php?action=save_state', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      sites: state.sites,
      readIds: Array.from(state.readIds),
      clips: state.clips
    })
  });
}

async function fetchFeeds(isManual) {
  const btn = document.getElementById('refreshBtn');
  btn.disabled = true;
  btn.textContent = '取得中...';
  try {
    const prevIds = new Set(state.articles.map(a => a.id));
    const res = await fetch('api.php?action=fetch_feeds');
    const json = await res.json();
    if (json.ok) {
      state.statuses = json.statuses || {};
      // テスト注入済みの記事は保持しつつマージ
      const injected = state.articles.filter(a => a.isTest);
      const mergedMap = new Map();
      [...injected, ...json.articles].forEach(a => mergedMap.set(a.id, a));
      state.articles = Array.from(mergedMap.values());

      if (prevIds.size > 0) {
        let newCount = 0;
        state.articles.forEach(a => {
          if (!prevIds.has(a.id)) {
            state.newIds.add(a.id);
            newCount++;
          }
        });
        if (newCount > 0) showToast(`🔔 ${newCount}件の新着情報を検知しました`);
        else if (isManual) showToast('最新の状態です（新着なし）');
      }
      const dt = new Date((json.fetchedAt || Date.now()/1000) * 1000);
      document.getElementById('lastUpdated').textContent = `最終更新: ${dt.toLocaleString('ja-JP')}`;
    }
  } catch (e) {
    showToast('取得エラーが発生しました');
  } finally {
    btn.disabled = false;
    btn.textContent = '🔄 今すぐ更新';
    renderSidebar();
    render();
  }
}

function setupAutoRefresh() {
  if (state.autoTimer) clearInterval(state.autoTimer);
  const ms = Number(document.getElementById('autoRefreshSelect').value);
  if (ms > 0) {
    state.autoTimer = setInterval(() => fetchFeeds(false), ms);
  }
}

function setView(v) {
  state.view = v;
  renderSidebar();
  render();
}

function renderSidebar() {
  document.getElementById('countAll').textContent = state.articles.length;
  document.getElementById('countClips').textContent = Object.keys(state.clips).length;
  document.getElementById('navAll').classList.toggle('active', state.view === 'all');
  document.getElementById('navClips').classList.toggle('active', state.view === 'clips');

  const container = document.getElementById('siteList');
  container.innerHTML = state.sites.map(s => {
    const st = state.statuses[s.id];
    const dotClass = st ? (st.ok ? 'ok' : 'err') : '';
    const count = state.articles.filter(a => a.siteId === s.id).length;
    const active = state.view === `site:${s.id}` ? 'active' : '';
    return `
      <div class="site-row">
        <button class="nav-btn ${active}" onclick="setView('site:${s.id}')">
          <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
            <span class="status-dot ${dotClass}"></span>${esc(s.name)}
          </span>
          <span class="badge-count">${count}</span>
        </button>
        <button class="site-del" title="削除" onclick="deleteSite('${s.id}')">✕</button>
      </div>`;
  }).join('');
}

function render() {
  const q = document.getElementById('searchInput').value.trim().toLowerCase();
  const sevFilter = document.getElementById('sevFilter').value;
  const listEl = document.getElementById('articleList');

  let items = [];
  if (state.view === 'clips') {
    document.getElementById('viewTitle').textContent = '📌 クリップ済み記事一覧';
    items = Object.values(state.clips).map(c => c.article);
  } else if (state.view.startsWith('site:')) {
    const sid = state.view.slice(5);
    const site = state.sites.find(s => s.id === sid);
    document.getElementById('viewTitle').textContent = site ? `🌐 ${site.name}` : 'サイト別';
    items = state.articles.filter(a => a.siteId === sid);
  } else {
    document.getElementById('viewTitle').textContent = '📡 すべての脆弱性情報（未読CRITICALは最上部固定）';
    items = [...state.articles];
  }

  // フィルタ
  items = items.filter(a => {
    if (sevFilter === 'CRITICAL' && a.severity !== 'CRITICAL') return false;
    if (sevFilter === 'HIGH' && !['CRITICAL', 'HIGH'].includes(a.severity)) return false;
    if (q) {
      const hay = `${a.title} ${a.summary} ${a.siteName} ${(a.cves||[]).join(' ')}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  // ソート：未読CRITICALを最優先、それ以外は時系列降順（既読になると自動で時系列位置へ戻る）
  items.sort((a, b) => {
    const aPinned = (a.severity === 'CRITICAL' && !state.readIds.has(a.id)) ? 1 : 0;
    const bPinned = (b.severity === 'CRITICAL' && !state.readIds.has(b.id)) ? 1 : 0;
    if (aPinned !== bPinned) return bPinned - aPinned;
    return b.timestamp - a.timestamp;
  });

  if (items.length === 0) {
    listEl.innerHTML = `<div class="empty">該当する記事がありません</div>`;
    return;
  }

  listEl.innerHTML = items.map(a => {
    const isRead = state.readIds.has(a.id);
    const isPinned = a.severity === 'CRITICAL' && !isRead;
    const isClipped = Boolean(state.clips[a.id]);
    const isNew = state.newIds.has(a.id);
    const dt = new Date(a.timestamp * 1000).toLocaleString('ja-JP');
    const cvesHtml = (a.cves || []).map(c =>
      `<a class="cve-tag" href="https://nvd.nist.gov/vuln/detail/${c}" target="_blank" rel="noopener">${c}</a>`
    ).join('');

    const memoHtml = (state.view === 'clips' && isClipped) ? `
      <div class="memo-box">
        <textarea id="memo-${a.id}" placeholder="対応状況や社内メモを記入...">${esc(state.clips[a.id].memo || '')}</textarea>
        <div style="display:flex; gap:8px;">
          <button class="btn btn-sm btn-primary" onclick="saveMemo('${a.id}')">💾 メモ保存</button>
          <button class="btn btn-sm" onclick="copyMarkdown('${a.id}')">📋 Markdownコピー</button>
        </div>
      </div>` : '';

    return `
      <article class="card ${isPinned ? 'pinned-critical' : ''} ${isRead ? 'read' : ''}">
        <div class="card-top">
          <span class="sev sev-${a.severity}">${a.severity}</span>
          ${isPinned ? '<span class="pill-pin">🚨 未読・最優先固定中</span>' : ''}
          ${isNew ? '<span class="pill-new">NEW</span>' : ''}
          ${isRead ? '<span class="pill-read">既読</span>' : ''}
          <span style="color:var(--accent); font-weight:600;">${esc(a.siteName)}</span>
          <span style="color:var(--muted); margin-left:auto;">${dt}</span>
        </div>
        <div class="card-title" onclick="openDetail('${a.id}')">${esc(a.title)}</div>
        <div class="card-summary">${esc(a.summary)}</div>
        ${cvesHtml ? `<div class="cve-list">${cvesHtml}</div>` : ''}
        <div class="card-actions">
          <a class="btn btn-sm" href="${esc(a.link)}" target="_blank" rel="noopener" onclick="markRead('${a.id}')">🔗 元記事を開く</a>
          <button class="btn btn-sm" onclick="toggleRead('${a.id}')">${isRead ? '未読に戻す' : '✓ 既読にする'}</button>
          <button class="btn btn-sm ${isClipped ? 'btn-primary' : ''}" onclick="toggleClip('${a.id}')">
            ${isClipped ? '📌 クリップ済' : '＋ クリップ'}
          </button>
        </div>
        ${memoHtml}
      </article>`;
  }).join('');
}

function findArticle(id) {
  return state.articles.find(a => a.id === id) || (state.clips[id] && state.clips[id].article);
}

async function markRead(id) {
  const a = findArticle(id);
  const wasPinned = a && a.severity === 'CRITICAL' && !state.readIds.has(id);
  state.readIds.add(id);
  state.newIds.delete(id);
  await saveState();
  render();
  if (wasPinned) showToast('既読にしました（時系列順に移動しました）');
}

async function toggleRead(id) {
  if (state.readIds.has(id)) {
    state.readIds.delete(id);
    await saveState();
    render();
    showToast('未読に戻しました');
  } else {
    await markRead(id);
  }
}

async function toggleClip(id) {
  const a = findArticle(id);
  if (!a) return;
  if (state.clips[id]) {
    delete state.clips[id];
    showToast('クリップを解除しました');
  } else {
    state.clips[id] = { article: a, memo: '', clippedAt: new Date().toISOString() };
    showToast('📌 記事をクリップしました');
  }
  await saveState();
  renderSidebar();
  render();
}

async function saveMemo(id) {
  const el = document.getElementById(`memo-${id}`);
  if (el && state.clips[id]) {
    state.clips[id].memo = el.value;
    await saveState();
    showToast('💾 メモをサーバーに保存しました');
  }
}

function copyMarkdown(id) {
  const c = state.clips[id];
  if (!c) return;
  const a = c.article;
  const md = `### [${a.severity}] ${a.title}\n- ソース: ${a.siteName}\n- URL: ${a.link}\n- CVE: ${(a.cves||[]).join(', ') || 'なし'}\n- メモ:\n${c.memo || '(なし)'}`;
  navigator.clipboard.writeText(md);
  showToast('📋 Markdownをコピーしました');
}

function openDetail(id) {
  const a = findArticle(id);
  if (!a) return;
  markRead(id);
  const dt = new Date(a.timestamp * 1000).toLocaleString('ja-JP');
  document.getElementById('detailBody').innerHTML = `
    <div class="card-top">
      <span class="sev sev-${a.severity}">${a.severity}</span>
      <span style="color:var(--accent);">${esc(a.siteName)}</span>
      <span style="color:var(--muted); margin-left:auto;">${dt}</span>
    </div>
    <h3 style="margin-top:8px; line-height:1.45;">${esc(a.title)}</h3>
    <p style="color:#cbd5e1; line-height:1.7; margin:12px 0;">${esc(a.summary)}</p>
    <a class="btn btn-primary" href="${esc(a.link)}" target="_blank" rel="noopener">🔗 元記事ページへ移動</a>
  `;
  document.getElementById('detailModal').classList.add('open');
}

function openSiteModal() { document.getElementById('siteModal').classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

async function addSite() {
  const name = document.getElementById('newSiteName').value.trim();
  const url = document.getElementById('newSiteUrl').value.trim();
  const rss = document.getElementById('newSiteRss').value.trim();
  if (!name || !rss) return alert('サイト名とRSS URLは必須です');
  state.sites.push({ id: 'site_' + Date.now(), name, url: url || rss, rss });
  await saveState();
  closeModal('siteModal');
  document.getElementById('newSiteName').value = '';
  document.getElementById('newSiteUrl').value = '';
  document.getElementById('newSiteRss').value = '';
  showToast(`サイト「${name}」を登録しました`);
  await fetchFeeds(true);
}

async function deleteSite(id) {
  if (!confirm('このサイトを登録解除しますか？')) return;
  state.sites = state.sites.filter(s => s.id !== id);
  if (state.view === `site:${id}`) state.view = 'all';
  await saveState();
  renderSidebar();
  render();
}

// テスト用イベント注入
function injectTestCritical() {
  const id = 'test_crit_' + Date.now();
  state.articles.unshift({
    id, isTest: true, siteId: 'cisa', siteName: 'CISA Advisories [TEST]',
    title: '【緊急テスト】ゼロデイ脆弱性 (CVE-2026-99999) の悪用を確認 - 直ちに対策を',
    link: 'https://www.cisa.gov/',
    summary: '2時間前に公開された設定のテスト記事です。未読の間は最上部に固定され、閲覧または既読にすると通常の時系列位置へ自動移動します。',
    timestamp: Math.floor(Date.now() / 1000) - 7200,
    severity: 'CRITICAL', cves: ['CVE-2026-99999']
  });
  state.newIds.add(id);
  renderSidebar();
  render();
  showToast('🚨 未読CRITICALを最上部に固定表示しました');
}

function injectTestNormal() {
  const id = 'test_norm_' + Date.now();
  state.articles.unshift({
    id, isTest: true, siteId: 'jvn', siteName: 'JVN iPedia [TEST]',
    title: '【新着テスト】Webアプリケーションにおけるクロスサイトスクリプティングの脆弱性',
    link: 'https://jvndb.jvn.jp/',
    summary: '最新時刻で追加された通常記事のテストです。',
    timestamp: Math.floor(Date.now() / 1000),
    severity: 'MEDIUM', cves: ['CVE-2026-12345']
  });
  state.newIds.add(id);
  renderSidebar();
  render();
  showToast('✨ 新着記事を時系列トップに追加しました');
}

function showToast(msg) {
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.classList.add('show');
  setTimeout(() => el.classList.remove('show'), 3200);
}

function esc(s) {
  return String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

init();
</script>
</body>
</html>