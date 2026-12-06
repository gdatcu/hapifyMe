/* ==========================================================================
   hapifyMe REST API v1 — Interactive OpenAPI 3.0.3 Documentation Engine
   ========================================================================== */
(() => {
  'use strict';

  const STORAGE_TOKEN_KEY = 'hapifyme_docs_jwt';
  const STORAGE_USER_KEY = 'hapifyme_docs_user';
  const STORAGE_THEME_KEY = 'hapifyme_docs_theme';
  const STORAGE_LANG_KEY = 'hapifyme_docs_lang';

  const state = {
    spec: null,
    operations: [], // [{ id, method, path, tag, op }]
    tagsMap: new Map(),
    viewMode: 'docs', // 'docs' | 'swagger'
    activePage: 'overview', // 'overview' | 'schemas' | opId
    searchQuery: '',
    methodFilter: 'ALL',
    authFilter: 'ALL',
    selectedServer: '',
    token: localStorage.getItem(STORAGE_TOKEN_KEY) || '',
    authUser: localStorage.getItem(STORAGE_USER_KEY) || '',
    codeLang: localStorage.getItem(STORAGE_LANG_KEY) || 'curl',
    selectedReqExampleKey: null,
    selectedReqContentType: null,
    selectedRespStatus: null,
    selectedRespExampleKey: null,
    respViewMode: 'example', // 'example' | 'schema'
    reqViewMode: 'example',  // 'example' | 'schema'
    playgroundValues: { path: {}, query: {}, body: '' },
    swaggerMounted: false,
    collapsedTags: new Set()
  };

  // DOM refs
  const $ = (sel) => document.querySelector(sel);
  const elSidebar = $('#sidebar');
  const elSidebarNav = $('#sidebar-nav');
  const elSearchInput = $('#search-input');
  const elDocsRoot = $('#docs-root');
  const elSwaggerWrapper = $('#swagger-wrapper');
  const elServerSelect = $('#server-select');
  const elAuthBtn = $('#auth-btn');
  const elHealthBadge = $('#health-badge');
  const elThemeBtn = $('#theme-btn');
  const elAuthModal = $('#auth-modal');

  // --------------------------------------------------------------------------
  // Utilities
  // --------------------------------------------------------------------------
  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatInlineMarkdown(text) {
    if (!text) return '';
    return escapeHtml(text)
      .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
      .replace(/`([^`]+)`/g, '<code>$1</code>')
      .replace(/\n/g, '<br>');
  }

  function highlightJson(objOrStr) {
    const raw = typeof objOrStr === 'string' ? objOrStr : JSON.stringify(objOrStr, null, 2);
    const escaped = escapeHtml(raw);
    return escaped.replace(
      /("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g,
      (match) => {
        if (/^"/.test(match)) {
          if (/:$/.test(match)) {
            return `<span class="syn-key">${match.slice(0, -1)}</span><span class="syn-punct">:</span>`;
          }
          return `<span class="syn-str">${match}</span>`;
        }
        if (/true|false/.test(match)) return `<span class="syn-bool">${match}</span>`;
        if (/null/.test(match)) return `<span class="syn-null">${match}</span>`;
        return `<span class="syn-num">${match}</span>`;
      }
    );
  }

  function resolveRef(ref) {
    if (!ref || !ref.startsWith('#/')) return null;
    const parts = ref.slice(2).split('/');
    let cur = state.spec;
    for (const part of parts) {
      if (cur == null || !(part in cur)) return null;
      cur = cur[part];
    }
    return cur;
  }

  function deref(obj, depth = 0) {
    if (!obj || typeof obj !== 'object' || depth > 12) return obj;
    if (obj.$ref) {
      const target = resolveRef(obj.$ref);
      return target ? deref(target, depth + 1) : obj;
    }
    if (Array.isArray(obj.allOf)) {
      const merged = { type: 'object', properties: {}, required: [] };
      for (const part of obj.allOf) {
        const d = deref(part, depth + 1);
        if (d && d.properties) Object.assign(merged.properties, d.properties);
        if (d && Array.isArray(d.required)) merged.required.push(...d.required);
        if (d && d.type && !merged.type) merged.type = d.type;
        if (d && d.description && !merged.description) merged.description = d.description;
      }
      if (obj.nullable) merged.nullable = true;
      if (obj.description) merged.description = obj.description;
      return merged;
    }
    return obj;
  }

  function getAuthType(op) {
    const sec = op.security !== undefined ? op.security : state.spec.security;
    if (!sec || sec.length === 0) return 'public';
    const hasEmpty = sec.some((s) => Object.keys(s).length === 0);
    if (hasEmpty) return 'optional';
    return 'protected';
  }

  function slugOpId(method, path) {
    return `${method.toLowerCase()}--${path.replace(/[^a-zA-Z0-9]+/g, '-').replace(/^-|-$/g, '') || 'root'}`;
  }

  function copyText(text, btn) {
    navigator.clipboard.writeText(text).then(() => {
      if (!btn) return;
      const prev = btn.textContent;
      btn.textContent = 'Copied';
      setTimeout(() => { btn.textContent = prev; }, 1400);
    }).catch(() => {});
  }

  function getCurrentBaseUrl() {
    let base = state.selectedServer || (state.spec?.servers?.[0]?.url || '');
    if (base.startsWith('/')) {
      base = window.location.origin + base;
    }
    return base.replace(/\/+$/, '');
  }

  // --------------------------------------------------------------------------
  // Theme & Auth Management
  // --------------------------------------------------------------------------
  function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem(STORAGE_THEME_KEY, theme);
    elThemeBtn.innerHTML = theme === 'dark' ? '☀' : '☾';
    elThemeBtn.title = theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme';
  }

  function setAuthToken(token, username = '') {
    state.token = (token || '').trim();
    state.authUser = username || '';
    if (state.token) {
      localStorage.setItem(STORAGE_TOKEN_KEY, state.token);
      if (state.authUser) localStorage.setItem(STORAGE_USER_KEY, state.authUser);
      else localStorage.removeItem(STORAGE_USER_KEY);
    } else {
      localStorage.removeItem(STORAGE_TOKEN_KEY);
      localStorage.removeItem(STORAGE_USER_KEY);
    }
    updateAuthButton();
    if (state.activePage !== 'overview' && state.activePage !== 'schemas') {
      updateCodeSnippetBox();
    }
  }

  function updateAuthButton() {
    if (state.token) {
      elAuthBtn.className = 'btn btn-authorized';
      const label = state.authUser ? `@${state.authUser}` : 'JWT Active';
      elAuthBtn.innerHTML = `<span>●</span><span>${escapeHtml(label)}</span>`;
    } else {
      elAuthBtn.className = 'btn btn-primary';
      elAuthBtn.innerHTML = `<span>Authorize</span>`;
    }
  }

  // --------------------------------------------------------------------------
  // Live Health Check
  // --------------------------------------------------------------------------
  async function checkApiHealth() {
    elHealthBadge.className = 'health-badge';
    elHealthBadge.innerHTML = `<span class="health-dot"></span><span>Checking…</span>`;
    const base = getCurrentBaseUrl();
    const start = performance.now();
    try {
      const res = await fetch(`${base}/health`, { headers: { Accept: 'application/json' } });
      const ms = Math.round(performance.now() - start);
      const data = await res.json().catch(() => null);
      if (res.ok && data?.data?.status === 'healthy') {
        elHealthBadge.className = 'health-badge online';
        elHealthBadge.innerHTML = `<span class="health-dot"></span><span>Online · ${ms}ms</span>`;
      } else {
        elHealthBadge.className = 'health-badge offline';
        elHealthBadge.innerHTML = `<span class="health-dot"></span><span>Degraded (${res.status})</span>`;
      }
    } catch {
      elHealthBadge.className = 'health-badge offline';
      elHealthBadge.innerHTML = `<span class="health-dot"></span><span>Unreachable</span>`;
    }
  }

  // --------------------------------------------------------------------------
  // Sidebar Rendering
  // --------------------------------------------------------------------------
  function renderSidebar() {
    const q = state.searchQuery.trim().toLowerCase();
    let html = `
      <div class="nav-static-group">
        <button class="nav-link ${state.activePage === 'overview' ? 'active' : ''}" data-nav="overview">
          <span>Overview &amp; Quick Start</span>
        </button>
        <button class="nav-link ${state.activePage === 'schemas' ? 'active' : ''}" data-nav="schemas">
          <span>Data Models &amp; Schemas</span>
          <span class="tag-count">${Object.keys(state.spec.components?.schemas || {}).length}</span>
        </button>
      </div>
    `;

    let totalVisible = 0;

    for (const [tagName, ops] of state.tagsMap.entries()) {
      const filtered = ops.filter((item) => {
        if (state.methodFilter !== 'ALL' && item.method !== state.methodFilter) return false;
        if (state.authFilter !== 'ALL') {
          const auth = getAuthType(item.op);
          if (state.authFilter === 'PUBLIC' && auth === 'protected') return false;
          if (state.authFilter === 'PROTECTED' && auth !== 'protected') return false;
        }
        if (q) {
          const hay = `${item.method} ${item.path} ${item.op.summary || ''} ${item.op.description || ''} ${tagName}`.toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });

      if (filtered.length === 0) continue;
      totalVisible += filtered.length;
      const collapsed = !q && state.collapsedTags.has(tagName);

      html += `
        <div class="tag-group ${collapsed ? 'collapsed' : ''}" data-tag="${escapeHtml(tagName)}">
          <button class="tag-header" data-toggle-tag="${escapeHtml(tagName)}">
            <span>${escapeHtml(tagName)}</span>
            <span class="tag-count">${filtered.length}</span>
          </button>
          <div class="tag-items">
            ${filtered.map((item) => `
              <button class="op-nav-item ${state.activePage === item.id ? 'active' : ''}" data-nav="${escapeHtml(item.id)}" title="${escapeHtml(item.op.summary || item.path)}">
                <span class="method-badge m-${item.method.toLowerCase()}">${item.method}</span>
                <span class="op-nav-path">${escapeHtml(item.path)}</span>
              </button>
            `).join('')}
          </div>
        </div>
      `;
    }

    if (totalVisible === 0) {
      html += `<div style="padding: 18px 12px; color: var(--text-muted); font-size: 13px; text-align: center;">No endpoints match your filter.</div>`;
    }

    elSidebarNav.innerHTML = html;

    elSidebarNav.querySelectorAll('[data-nav]').forEach((btn) => {
      btn.addEventListener('click', () => {
        navigateTo(btn.getAttribute('data-nav'));
        closeMobileSidebar();
      });
    });

    elSidebarNav.querySelectorAll('[data-toggle-tag]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const tag = btn.getAttribute('data-toggle-tag');
        if (state.collapsedTags.has(tag)) state.collapsedTags.delete(tag);
        else state.collapsedTags.add(tag);
        renderSidebar();
      });
    });
  }

  // --------------------------------------------------------------------------
  // Schema Tree Renderer
  // --------------------------------------------------------------------------
  function renderSchemaTree(rawSchema, depth = 0) {
    const schema = deref(rawSchema);
    if (!schema) return '<div class="param-desc">No schema defined.</div>';

    if (schema.type === 'array' && schema.items) {
      return `
        <div class="schema-tree">
          <div class="schema-node">
            <div class="param-top">
              <span class="param-name">items[]</span>
              <span class="param-type">array&lt;${escapeHtml(deref(schema.items)?.type || 'object')}&gt;</span>
            </div>
            ${renderSchemaFields(deref(schema.items), depth + 1)}
          </div>
        </div>
      `;
    }

    if (schema.properties) {
      return `<div class="schema-tree">${renderSchemaFields(schema, depth)}</div>`;
    }

    return `<div class="schema-tree"><div class="schema-node"><span class="param-type">${escapeHtml(schema.type || 'any')}</span></div></div>`;
  }

  function renderSchemaFields(schema, depth = 0) {
    if (!schema || !schema.properties || depth > 5) return '';
    const reqSet = new Set(schema.required || []);
    return Object.entries(schema.properties).map(([propName, rawProp]) => {
      const prop = deref(rawProp) || {};
      const isReq = reqSet.has(propName);
      let typeLabel = prop.type || (prop.properties ? 'object' : 'any');
      if (prop.type === 'array' && prop.items) {
        const itemType = deref(prop.items)?.type || 'object';
        typeLabel = `array<${itemType}>`;
      }
      if (prop.format) typeLabel += ` (${prop.format})`;
      if (prop.nullable) typeLabel += ' | null';

      let nestedHtml = '';
      if (prop.properties && depth < 4) {
        nestedHtml = `<div class="schema-children">${renderSchemaFields(prop, depth + 1)}</div>`;
      } else if (prop.type === 'array' && prop.items) {
        const itemSchema = deref(prop.items);
        if (itemSchema?.properties && depth < 4) {
          nestedHtml = `<div class="schema-children">${renderSchemaFields(itemSchema, depth + 1)}</div>`;
        }
      }

      const enumHtml = Array.isArray(prop.enum)
        ? prop.enum.filter((v) => v !== null).map((v) => `<span class="badge-enum">${escapeHtml(String(v))}</span>`).join(' ')
        : '';

      return `
        <div class="schema-node">
          <div class="param-top">
            <span class="param-name">${escapeHtml(propName)}</span>
            <span class="param-type">${escapeHtml(typeLabel)}</span>
            ${isReq ? '<span class="badge-req">required</span>' : ''}
            ${enumHtml}
          </div>
          ${prop.description ? `<div class="param-desc">${formatInlineMarkdown(prop.description)}</div>` : ''}
          ${prop.example !== undefined && typeof prop.example !== 'object' ? `<div class="param-example">Example: ${escapeHtml(JSON.stringify(prop.example))}</div>` : ''}
          ${nestedHtml}
        </div>
      `;
    }).join('');
  }

  // --------------------------------------------------------------------------
  // Overview Page
  // --------------------------------------------------------------------------
  function renderOverview() {
    const info = state.spec.info;
    let totalReqEx = 0;
    let totalRespEx = 0;
    let totalResps = 0;
    state.operations.forEach(({ op }) => {
      Object.values(op.requestBody?.content || {}).forEach((ct) => {
        if (ct.examples) totalReqEx += Object.keys(ct.examples).length;
      });
      Object.values(op.responses || {}).forEach((rRaw) => {
        totalResps++;
        const r = deref(rRaw);
        const ct = r?.content?.['application/json'];
        if (ct?.examples) totalRespEx += Object.keys(ct.examples).length;
      });
    });

    const successEnvelope = {
      success: true,
      status: 200,
      data: { id: 108, body: 'Hello hapifyMe!' },
      meta: { page: 1, limit: 10, has_more: true }
    };

    const errorEnvelope = {
      success: false,
      status: 422,
      message: 'Validation failed',
      errors: { email: 'Invalid email address', password: 'Password must be at least 5 characters long' }
    };

    const tagsHtml = (state.spec.tags || []).map((t) => {
      const ops = state.tagsMap.get(t.name) || [];
      const firstId = ops[0]?.id || 'overview';
      return `
        <button class="tag-card" data-jump="${escapeHtml(firstId)}">
          <div class="tag-card-head">
            <span class="tag-card-title">${escapeHtml(t.name)}</span>
            <span class="tag-count">${ops.length} endpoints</span>
          </div>
          <p class="tag-card-desc">${escapeHtml(t.description || '')}</p>
        </button>
      `;
    }).join('');

    elDocsRoot.innerHTML = `
      <div class="overview-container">
        <div class="hero-block">
          <h1>${escapeHtml(info.title)} <span class="version-pill">v${escapeHtml(info.version)}</span></h1>
          <p class="hero-subtitle">
            Complete interactive API reference for hapifyMe web, Android, iOS, and automated test clients.
            Every endpoint includes verified request payloads, multi-language code generators, complete response schemas, and live try-it-out execution.
          </p>
          <div class="hero-actions">
            <button class="btn btn-primary" id="hero-auth-btn">${state.token ? 'Manage JWT Token' : 'Quick Login &amp; Authorize'}</button>
            <button class="btn" id="hero-start-btn">Explore POST /auth/login →</button>
            <a class="btn" href="openapi.json" target="_blank" rel="noopener">OpenAPI 3.0 JSON</a>
            <a class="btn" href="../../../resources/api-doc/hapifyMe-v1.postman_collection.json" download>Postman Collection</a>
          </div>
        </div>

        <div class="stats-strip">
          <div class="stat-tile">
            <div class="stat-value">${state.operations.length}</div>
            <div class="stat-label">Documented Endpoints</div>
          </div>
          <div class="stat-tile">
            <div class="stat-value">${totalResps}</div>
            <div class="stat-label">Documented Status Codes</div>
          </div>
          <div class="stat-tile">
            <div class="stat-value">${totalRespEx}</div>
            <div class="stat-label">Response JSON Examples</div>
          </div>
          <div class="stat-tile">
            <div class="stat-value">${totalReqEx}</div>
            <div class="stat-label">Request Payload Examples</div>
          </div>
        </div>

        <div class="overview-grid">
          <div class="panel-card">
            <h2>Standard Success &amp; Pagination Envelope</h2>
            <p>Every successful <code>2xx</code> endpoint returns a uniform envelope with <code>success</code>, <code>status</code>, and <code>data</code>. Paginated collections also include <code>meta</code>.</p>
            <div class="code-card">
              <pre class="code-pre" tabindex="0">${highlightJson(successEnvelope)}</pre>
            </div>
          </div>
          <div class="panel-card">
            <h2>Standard Error &amp; Validation Envelope</h2>
            <p>All <code>4xx</code> and <code>5xx</code> errors return <code>success: false</code> with a human-readable <code>message</code> and optional field-level <code>errors</code> map.</p>
            <div class="code-card">
              <pre class="code-pre" tabindex="0">${highlightJson(errorEnvelope)}</pre>
            </div>
          </div>
        </div>

        <div class="panel-card" style="margin-bottom: 28px;">
          <h2>Authentication Flow (JWT Bearer)</h2>
          <p>
            Call <code>POST /auth/login</code> or <code>POST /auth/register</code> to receive a 30-day HS256 JWT token, then send
            <code>Authorization: Bearer &lt;token&gt;</code> on protected endpoints. Use the <strong>Authorize</strong> button in the header to sign in directly and auto-attach your token across every interactive request and code sample.
          </p>
          <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top: 8px;">
            <span class="auth-pill protected">Bearer JWT — Auth Required</span>
            <span class="auth-pill optional">Optional Auth — Personalized when signed in</span>
            <span class="auth-pill public">Public — No Token Required</span>
          </div>
        </div>

        <h2 style="font-size: 16px; margin: 0 0 14px; letter-spacing: -0.01em;">Browse by Resource Group</h2>
        <div class="tag-directory">${tagsHtml}</div>
      </div>
    `;

    $('#hero-auth-btn')?.addEventListener('click', openAuthModal);
    $('#hero-start-btn')?.addEventListener('click', () => navigateTo(slugOpId('POST', '/auth/login')));
    elDocsRoot.querySelectorAll('[data-jump]').forEach((btn) => {
      btn.addEventListener('click', () => navigateTo(btn.getAttribute('data-jump')));
    });
  }

  // --------------------------------------------------------------------------
  // Schemas Explorer Page
  // --------------------------------------------------------------------------
  function renderSchemasPage() {
    const schemas = state.spec.components?.schemas || {};
    const cardsHtml = Object.entries(schemas).map(([name, schema]) => `
      <div class="schema-card" id="schema-${escapeHtml(name)}">
        <div class="schema-card-head">
          <h3>${escapeHtml(name)}</h3>
          <span class="param-type">${escapeHtml(schema.type || 'object')}</span>
        </div>
        ${renderSchemaTree(schema)}
      </div>
    `).join('');

    elDocsRoot.innerHTML = `
      <div class="schemas-container">
        <h1 style="margin: 0 0 8px; font-size: 26px; font-weight: 800; letter-spacing: -0.025em;">Data Models &amp; Schemas</h1>
        <p style="margin: 0 0 24px; color: var(--text-secondary);">Reusable OpenAPI 3.0.3 object definitions referenced across all ${state.operations.length} hapifyMe REST API endpoints.</p>
        ${cardsHtml}
      </div>
    `;
  }

  // --------------------------------------------------------------------------
  // Endpoint Reference + Live Playground Page
  // --------------------------------------------------------------------------
  function initEndpointState(item) {
    const op = item.op;
    const params = (op.parameters || []).map((p) => deref(p));
    state.playgroundValues = { path: {}, query: {}, body: '' };

    params.forEach((p) => {
      const defVal = p.example !== undefined ? String(p.example) : (p.schema?.default !== undefined ? String(p.schema.default) : '');
      if (p.in === 'path') state.playgroundValues.path[p.name] = defVal;
      if (p.in === 'query') state.playgroundValues.query[p.name] = p.required ? defVal : (p.example !== undefined ? String(p.example) : '');
    });

    const contentTypes = Object.keys(op.requestBody?.content || {});
    state.selectedReqContentType = contentTypes.includes('application/json') ? 'application/json' : (contentTypes[0] || null);

    if (state.selectedReqContentType) {
      const ctObj = op.requestBody.content[state.selectedReqContentType];
      const exKeys = Object.keys(ctObj.examples || {});
      state.selectedReqExampleKey = exKeys[0] || null;
      if (state.selectedReqExampleKey) {
        state.playgroundValues.body = JSON.stringify(ctObj.examples[state.selectedReqExampleKey].value, null, 2);
      }
    } else {
      state.selectedReqExampleKey = null;
    }

    const respCodes = Object.keys(op.responses || {});
    state.selectedRespStatus = respCodes[0] || null;
    syncRespExampleKey(op);
    state.reqViewMode = 'example';
    state.respViewMode = 'example';
  }

  function syncRespExampleKey(op) {
    if (!state.selectedRespStatus) {
      state.selectedRespExampleKey = null;
      return;
    }
    const resp = deref(op.responses[state.selectedRespStatus]);
    const examples = resp?.content?.['application/json']?.examples || {};
    state.selectedRespExampleKey = Object.keys(examples)[0] || null;
  }

  function buildResolvedUrl(item) {
    let p = item.path;
    const params = (item.op.parameters || []).map((x) => deref(x));
    for (const param of params) {
      if (param.in === 'path') {
        const val = state.playgroundValues.path[param.name] || `{${param.name}}`;
        p = p.replace(`{${param.name}}`, encodeURIComponent(val));
      }
    }
    const queryPairs = [];
    for (const param of params) {
      if (param.in === 'query') {
        const val = state.playgroundValues.query[param.name];
        if (val !== undefined && val !== '') {
          queryPairs.push(`${encodeURIComponent(param.name)}=${encodeURIComponent(val)}`);
        }
      }
    }
    const base = getCurrentBaseUrl();
    const qs = queryPairs.length ? `?${queryPairs.join('&')}` : '';
    return `${base}${p === '/' ? '/' : p}${qs}`;
  }

  function generateCodeSnippet(item, lang) {
    const url = buildResolvedUrl(item);
    const method = item.method;
    const authType = getAuthType(item.op);
    const tokenDisplay = state.token ? state.token : '<YOUR_JWT_TOKEN>';
    const sendAuth = authType === 'protected' || (authType === 'optional' && Boolean(state.token));
    const isMultipart = state.selectedReqContentType === 'multipart/form-data';
    const hasJsonBody = Boolean(item.op.requestBody) && !isMultipart && state.playgroundValues.body.trim() !== '';
    const bodyRaw = state.playgroundValues.body.trim();

    if (lang === 'curl') {
      const lines = [`curl -X ${method} "${url}"`, `  -H "Accept: application/json"`];
      if (sendAuth) lines.push(`  -H "Authorization: Bearer ${tokenDisplay}"`);
      if (isMultipart) {
        lines.push(`  -F "file=@/path/to/photo.jpg"`);
      } else if (hasJsonBody) {
        lines.push(`  -H "Content-Type: application/json"`);
        lines.push(`  -d '${bodyRaw.replace(/'/g, "'\\''")}'`);
      }
      return lines.join(' \\\n');
    }

    if (lang === 'js') {
      const headers = { Accept: 'application/json' };
      if (sendAuth) headers.Authorization = `Bearer ${tokenDisplay}`;
      if (hasJsonBody) headers['Content-Type'] = 'application/json';
      if (isMultipart) {
        return [
          `const formData = new FormData();`,
          `formData.append('file', fileInput.files[0]);`,
          ``,
          `const response = await fetch('${url}', {`,
          `  method: '${method}',`,
          `  headers: ${JSON.stringify(headers, null, 2).replace(/\n/g, '\n  ')},`,
          `  body: formData`,
          `});`,
          `const data = await response.json();`,
          `console.log(data);`
        ].join('\n');
      }
      const opts = [
        `  method: '${method}',`,
        `  headers: ${JSON.stringify(headers, null, 2).replace(/\n/g, '\n  ')}${hasJsonBody ? ',' : ''}`
      ];
      if (hasJsonBody) opts.push(`  body: JSON.stringify(${bodyRaw.replace(/\n/g, '\n  ')})`);
      return [
        `const response = await fetch('${url}', {`,
        ...opts,
        `});`,
        `const result = await response.json();`,
        `console.log(result);`
      ].join('\n');
    }

    if (lang === 'axios') {
      const headers = { Accept: 'application/json' };
      if (sendAuth) headers.Authorization = `Bearer ${tokenDisplay}`;
      if (hasJsonBody) headers['Content-Type'] = 'application/json';
      if (isMultipart) {
        return [
          `import axios from 'axios';`,
          ``,
          `const formData = new FormData();`,
          `formData.append('file', file);`,
          ``,
          `const { data } = await axios.post('${url}', formData, {`,
          `  headers: ${JSON.stringify(headers, null, 2).replace(/\n/g, '\n  ')}`,
          `});`,
          `console.log(data);`
        ].join('\n');
      }
      const cfg = [
        `  method: '${method.toLowerCase()}',`,
        `  url: '${url}',`,
        `  headers: ${JSON.stringify(headers, null, 2).replace(/\n/g, '\n  ')}${hasJsonBody ? ',' : ''}`
      ];
      if (hasJsonBody) cfg.push(`  data: ${bodyRaw.replace(/\n/g, '\n  ')}`);
      return [
        `import axios from 'axios';`,
        ``,
        `const { data } = await axios({`,
        ...cfg,
        `});`,
        `console.log(data);`
      ].join('\n');
    }

    if (lang === 'python') {
      const hdrs = [`    "Accept": "application/json"`];
      if (sendAuth) hdrs.push(`    "Authorization": "Bearer ${tokenDisplay}"`);
      if (isMultipart) {
        return [
          `import requests`,
          ``,
          `headers = {`,
          hdrs.join(',\n'),
          `}`,
          `with open("photo.jpg", "rb") as f:`,
          `    response = requests.${method.toLowerCase()}("${url}", headers=headers, files={"file": f})`,
          `print(response.status_code, response.json())`
        ].join('\n');
      }
      const lines = [
        `import requests`,
        ``,
        `headers = {`,
        hdrs.join(',\n'),
        `}`
      ];
      if (hasJsonBody) {
        const pyPayload = bodyRaw.replace(/\btrue\b/g, 'True').replace(/\bfalse\b/g, 'False').replace(/\bnull\b/g, 'None');
        lines.push(`payload = ${pyPayload}`);
        lines.push(`response = requests.${method.toLowerCase()}("${url}", headers=headers, json=payload)`);
      } else {
        lines.push(`response = requests.${method.toLowerCase()}("${url}", headers=headers)`);
      }
      lines.push(`print(response.status_code, response.json())`);
      return lines.join('\n');
    }

    // PHP cURL
    const phpHeaders = [`'Accept: application/json'`];
    if (sendAuth) phpHeaders.push(`'Authorization: Bearer ${tokenDisplay}'`);
    if (hasJsonBody) phpHeaders.push(`'Content-Type: application/json'`);
    const lines = [
      `<?php`,
      `$ch = curl_init('${url}');`,
      `curl_setopt_array($ch, [`,
      `    CURLOPT_RETURNTRANSFER => true,`,
      `    CURLOPT_CUSTOMREQUEST  => '${method}',`,
      `    CURLOPT_HTTPHEADER     => [${phpHeaders.join(', ')}],`
    ];
    if (isMultipart) {
      lines.push(`    CURLOPT_POSTFIELDS     => ['file' => new CURLFile('/path/to/photo.jpg')],`);
    } else if (hasJsonBody) {
      lines.push(`    CURLOPT_POSTFIELDS     => '${bodyRaw.replace(/'/g, "\\'")}',`);
    }
    lines.push(`]);`);
    lines.push(`$response = json_decode(curl_exec($ch), true);`);
    lines.push(`curl_close($ch);`);
    lines.push(`print_r($response);`);
    return lines.join('\n');
  }

  function getActiveOperation() {
    return state.operations.find((o) => o.id === state.activePage) || null;
  }

  function updateCodeSnippetBox() {
    const item = getActiveOperation();
    const pre = $('#code-snippet-pre');
    if (!item || !pre) return;
    const code = generateCodeSnippet(item, state.codeLang);
    pre.textContent = code;
  }

  function renderEndpointPage(item) {
    const op = item.op;
    const authType = getAuthType(op);
    const authLabel = authType === 'protected' ? 'Bearer JWT Required' : (authType === 'optional' ? 'Optional Bearer JWT' : 'Public Endpoint');
    const params = (op.parameters || []).map((p) => deref(p));
    const highlightedPath = escapeHtml(item.path).replace(/\{([^}]+)\}/g, '<span class="path-param">{$1}</span>');

    // Parameters Section
    let paramsHtml = '';
    if (params.length > 0) {
      paramsHtml = `
        <div class="doc-section">
          <div class="doc-section-header">
            <h3>Request Parameters</h3>
            <span class="tag-count">${params.length}</span>
          </div>
          <div class="param-list">
            ${params.map((p) => {
              const s = deref(p.schema) || {};
              const enums = Array.isArray(s.enum) ? s.enum.map((v) => `<span class="badge-enum">${escapeHtml(v)}</span>`).join(' ') : '';
              return `
                <div class="param-row">
                  <div class="param-top">
                    <span class="param-name">${escapeHtml(p.name)}</span>
                    <span class="badge-in">${escapeHtml(p.in)}</span>
                    <span class="param-type">${escapeHtml(s.type || 'string')}${s.default !== undefined ? ` = ${escapeHtml(String(s.default))}` : ''}</span>
                    ${p.required ? '<span class="badge-req">required</span>' : ''}
                    ${enums}
                  </div>
                  ${p.description ? `<div class="param-desc">${formatInlineMarkdown(p.description)}</div>` : ''}
                  ${p.example !== undefined ? `<div class="param-example">Example: <code>${escapeHtml(String(p.example))}</code></div>` : ''}
                </div>
              `;
            }).join('')}
          </div>
        </div>
      `;
    }

    // Request Body Section
    let reqBodyHtml = '';
    if (op.requestBody && op.requestBody.content) {
      const contentTypes = Object.keys(op.requestBody.content);
      const activeCt = state.selectedReqContentType || contentTypes[0];
      const ctObj = op.requestBody.content[activeCt];
      const examples = ctObj.examples || {};
      const exKeys = Object.keys(examples);
      const activeExKey = state.selectedReqExampleKey && examples[state.selectedReqExampleKey] ? state.selectedReqExampleKey : exKeys[0];

      reqBodyHtml = `
        <div class="doc-section">
          <div class="doc-section-header">
            <h3>Request Body ${op.requestBody.required ? '<span class="badge-req" style="margin-left:6px;">required</span>' : ''}</h3>
            <div class="pill-group">
              ${contentTypes.map((ct) => `
                <button class="pill-btn ${ct === activeCt ? 'active' : ''}" data-req-ct="${escapeHtml(ct)}">${escapeHtml(ct)}</button>
              `).join('')}
            </div>
          </div>

          <div class="sub-tabs">
            <div class="pill-group">
              ${exKeys.length > 0 ? `<button class="pill-btn ${state.reqViewMode === 'example' ? 'active' : ''}" data-req-mode="example">Examples (${exKeys.length})</button>` : ''}
              <button class="pill-btn ${state.reqViewMode === 'schema' || exKeys.length === 0 ? 'active' : ''}" data-req-mode="schema">Schema</button>
            </div>
            ${state.reqViewMode === 'example' && exKeys.length > 1 ? `
              <div class="pill-group">
                ${exKeys.map((k) => `
                  <button class="pill-btn ${k === activeExKey ? 'active' : ''}" data-req-ex="${escapeHtml(k)}">${escapeHtml(examples[k].summary || k)}</button>
                `).join('')}
              </div>
            ` : ''}
          </div>

          ${state.reqViewMode === 'example' && activeExKey ? `
            <div class="code-card">
              <div class="code-card-head">
                <span>${escapeHtml(examples[activeExKey].summary || activeExKey)}</span>
                <div style="display:flex; gap:6px;">
                  <button class="code-copy-btn" data-use-in-playground="${escapeHtml(activeExKey)}">Load in Playground</button>
                  <button class="code-copy-btn" data-copy-req-ex="1">Copy JSON</button>
                </div>
              </div>
              <pre class="code-pre" tabindex="0">${highlightJson(examples[activeExKey].value)}</pre>
            </div>
          ` : renderSchemaTree(ctObj.schema)}
        </div>
      `;
    }

    // Responses Section
    const respCodes = Object.keys(op.responses || {});
    const activeCode = state.selectedRespStatus && op.responses[state.selectedRespStatus] ? state.selectedRespStatus : respCodes[0];
    const activeResp = deref(op.responses[activeCode]);
    const respJson = activeResp?.content?.['application/json'] || {};
    const respExamples = respJson.examples || {};
    const respExKeys = Object.keys(respExamples);
    const activeRespExKey = state.selectedRespExampleKey && respExamples[state.selectedRespExampleKey] ? state.selectedRespExampleKey : respExKeys[0];

    const responsesHtml = `
      <div class="doc-section">
        <div class="doc-section-header">
          <h3>Responses</h3>
          <span class="tag-count">${respCodes.length} status codes</span>
        </div>

        <div class="status-tabs">
          ${respCodes.map((code) => {
            const cls = code.startsWith('2') ? 's-2xx' : (code.startsWith('4') ? 's-4xx' : 's-5xx');
            return `<button class="status-tab ${cls} ${code === activeCode ? 'active' : ''}" data-resp-code="${escapeHtml(code)}">${escapeHtml(code)}</button>`;
          }).join('')}
        </div>

        <p style="margin: 0 0 12px; font-size: 13px; color: var(--text-secondary);">
          <strong>HTTP ${escapeHtml(activeCode)}</strong> — ${formatInlineMarkdown(activeResp?.description || '')}
        </p>

        <div class="sub-tabs">
          <div class="pill-group">
            <button class="pill-btn ${state.respViewMode === 'example' ? 'active' : ''}" data-resp-mode="example">Example Response (${respExKeys.length})</button>
            <button class="pill-btn ${state.respViewMode === 'schema' ? 'active' : ''}" data-resp-mode="schema">Response Schema</button>
          </div>
          ${state.respViewMode === 'example' && respExKeys.length > 1 ? `
            <div class="pill-group">
              ${respExKeys.map((k) => `
                <button class="pill-btn ${k === activeRespExKey ? 'active' : ''}" data-resp-ex="${escapeHtml(k)}">${escapeHtml(respExamples[k].summary || k)}</button>
              `).join('')}
            </div>
          ` : ''}
        </div>

        ${state.respViewMode === 'example' && activeRespExKey ? `
          <div class="code-card">
            <div class="code-card-head">
              <span>${escapeHtml(respExamples[activeRespExKey].summary || activeRespExKey)} · application/json</span>
              <button class="code-copy-btn" data-copy-resp-ex="1">Copy JSON</button>
            </div>
            <pre class="code-pre" tabindex="0">${highlightJson(respExamples[activeRespExKey].value)}</pre>
          </div>
        ` : renderSchemaTree(respJson.schema)}
      </div>
    `;

    // Playground Inputs
    const pathInputsHtml = params.filter((p) => p.in === 'path').map((p) => `
      <div class="field-group">
        <label class="field-label"><span>Path: <code>{${escapeHtml(p.name)}}</code></span><span class="badge-req">required</span></label>
        <input class="field-input" data-pg-path="${escapeHtml(p.name)}" value="${escapeHtml(state.playgroundValues.path[p.name] || '')}" placeholder="${escapeHtml(String(p.example || ''))}" />
      </div>
    `).join('');

    const queryInputsHtml = params.filter((p) => p.in === 'query').map((p) => `
      <div class="field-group">
        <label class="field-label"><span>Query: <code>?${escapeHtml(p.name)}</code></span>${p.required ? '<span class="badge-req">required</span>' : '<span class="param-type">optional</span>'}</label>
        <input class="field-input" data-pg-query="${escapeHtml(p.name)}" value="${escapeHtml(state.playgroundValues.query[p.name] || '')}" placeholder="${escapeHtml(String(p.example || ''))}" />
      </div>
    `).join('');

    const isMultipart = state.selectedReqContentType === 'multipart/form-data';
    let bodyEditorHtml = '';
    if (op.requestBody) {
      if (isMultipart) {
        bodyEditorHtml = `
          <div class="field-group">
            <label class="field-label"><span>Multipart File (<code>file</code>)</span><span class="param-type">JPG / PNG / GIF / WEBP</span></label>
            <input type="file" id="pg-file-input" class="field-input" accept="image/*" />
          </div>
        `;
      } else {
        bodyEditorHtml = `
          <div class="field-group">
            <label class="field-label">
              <span>JSON Request Body</span>
              <button class="btn btn-sm" type="button" id="pg-format-btn">Format JSON</button>
            </label>
            <textarea id="pg-body-input" class="field-textarea" spellcheck="false">${escapeHtml(state.playgroundValues.body)}</textarea>
          </div>
        `;
      }
    }

    elDocsRoot.innerHTML = `
      <div class="endpoint-layout">
        <article class="endpoint-docs">
          <div class="endpoint-breadcrumb">
            <span>${escapeHtml(item.tag)}</span>
            <span>/</span>
            <span>${escapeHtml(op.operationId || item.path)}</span>
          </div>

          <h1 class="endpoint-title">${escapeHtml(op.summary || item.path)}</h1>

          <div class="endpoint-url-bar">
            <span class="method-badge lg m-${item.method.toLowerCase()}">${item.method}</span>
            <span class="endpoint-path-text">${highlightedPath}</span>
            <button class="btn btn-sm" id="copy-url-btn">Copy URL</button>
          </div>

          <div class="endpoint-meta-row">
            <span class="auth-pill ${authType}">${authLabel}</span>
            ${op.operationId ? `<span class="op-id-chip">operationId: ${escapeHtml(op.operationId)}</span>` : ''}
          </div>

          <p class="endpoint-description">${formatInlineMarkdown(op.description || '')}</p>

          ${paramsHtml}
          ${reqBodyHtml}
          ${responsesHtml}
        </article>

        <aside class="endpoint-playground">
          <div class="playground-sticky">
            <div class="code-card">
              <div class="code-card-head">
                <div class="lang-tabs">
                  ${[
                    ['curl', 'cURL'],
                    ['js', 'Fetch'],
                    ['axios', 'Axios'],
                    ['python', 'Python'],
                    ['php', 'PHP']
                  ].map(([id, label]) => `
                    <button class="lang-tab ${state.codeLang === id ? 'active' : ''}" data-lang="${id}">${label}</button>
                  `).join('')}
                </div>
                <button class="code-copy-btn" id="copy-code-btn">Copy</button>
              </div>
              <pre class="code-pre" tabindex="0" id="code-snippet-pre">${escapeHtml(generateCodeSnippet(item, state.codeLang))}</pre>
            </div>

            <div class="try-card">
              <div class="try-card-head">
                <h4>Live Playground</h4>
                <button class="btn btn-primary btn-sm" id="pg-send-btn">Send Request →</button>
              </div>
              <div class="try-card-body">
                ${authType === 'protected' && !state.token ? `
                  <div style="font-size:12px; padding:8px 10px; border-radius:6px; background:var(--warn-bg); color:var(--warn-fg); display:flex; align-items:center; justify-content:space-between; gap:8px;">
                    <span>Protected endpoint — add a JWT token to test live.</span>
                    <button class="btn btn-sm" id="pg-quick-auth">Authorize</button>
                  </div>
                ` : ''}
                ${pathInputsHtml}
                ${queryInputsHtml}
                ${bodyEditorHtml}
                ${!pathInputsHtml && !queryInputsHtml && !bodyEditorHtml ? `<div style="font-size:12.5px; color:var(--text-muted);">No parameters required — click <strong>Send Request</strong> to execute against <code>${escapeHtml(getCurrentBaseUrl())}</code>.</div>` : ''}
                <div id="pg-response-container"></div>
              </div>
            </div>
          </div>
        </aside>
      </div>
    `;

    bindEndpointEvents(item, activeRespExKey);
  }

  function bindEndpointEvents(item, activeRespExKey) {
    const op = item.op;

    $('#copy-url-btn')?.addEventListener('click', (e) => {
      copyText(buildResolvedUrl(item), e.currentTarget);
    });

    $('#copy-code-btn')?.addEventListener('click', (e) => {
      copyText(generateCodeSnippet(item, state.codeLang), e.currentTarget);
    });

    $('#pg-quick-auth')?.addEventListener('click', openAuthModal);

    // Language switch
    elDocsRoot.querySelectorAll('[data-lang]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.codeLang = btn.getAttribute('data-lang');
        localStorage.setItem(STORAGE_LANG_KEY, state.codeLang);
        elDocsRoot.querySelectorAll('[data-lang]').forEach((b) => b.classList.toggle('active', b === btn));
        updateCodeSnippetBox();
      });
    });

    // Request content-type switch
    elDocsRoot.querySelectorAll('[data-req-ct]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.selectedReqContentType = btn.getAttribute('data-req-ct');
        const ctObj = op.requestBody.content[state.selectedReqContentType];
        const exKeys = Object.keys(ctObj.examples || {});
        state.selectedReqExampleKey = exKeys[0] || null;
        if (state.selectedReqExampleKey) {
          state.playgroundValues.body = JSON.stringify(ctObj.examples[state.selectedReqExampleKey].value, null, 2);
        }
        renderEndpointPage(item);
      });
    });

    // Request view mode switch
    elDocsRoot.querySelectorAll('[data-req-mode]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.reqViewMode = btn.getAttribute('data-req-mode');
        renderEndpointPage(item);
      });
    });

    // Request example switch
    elDocsRoot.querySelectorAll('[data-req-ex]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const key = btn.getAttribute('data-req-ex');
        state.selectedReqExampleKey = key;
        const ctObj = op.requestBody.content[state.selectedReqContentType];
        if (ctObj?.examples?.[key]) {
          state.playgroundValues.body = JSON.stringify(ctObj.examples[key].value, null, 2);
        }
        renderEndpointPage(item);
      });
    });

    // Load request example into playground
    elDocsRoot.querySelectorAll('[data-use-in-playground]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const key = btn.getAttribute('data-use-in-playground');
        const ctObj = op.requestBody.content[state.selectedReqContentType];
        if (ctObj?.examples?.[key]) {
          state.playgroundValues.body = JSON.stringify(ctObj.examples[key].value, null, 2);
          const ta = $('#pg-body-input');
          if (ta) ta.value = state.playgroundValues.body;
          updateCodeSnippetBox();
          btn.textContent = 'Loaded!';
          setTimeout(() => { btn.textContent = 'Load in Playground'; }, 1000);
        }
      });
    });

    elDocsRoot.querySelector('[data-copy-req-ex]')?.addEventListener('click', (e) => {
      const ctObj = op.requestBody.content[state.selectedReqContentType];
      const ex = ctObj?.examples?.[state.selectedReqExampleKey];
      if (ex) copyText(JSON.stringify(ex.value, null, 2), e.currentTarget);
    });

    // Response status tabs
    elDocsRoot.querySelectorAll('[data-resp-code]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.selectedRespStatus = btn.getAttribute('data-resp-code');
        syncRespExampleKey(op);
        renderEndpointPage(item);
      });
    });

    // Response mode tabs
    elDocsRoot.querySelectorAll('[data-resp-mode]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.respViewMode = btn.getAttribute('data-resp-mode');
        renderEndpointPage(item);
      });
    });

    // Response example tabs
    elDocsRoot.querySelectorAll('[data-resp-ex]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.selectedRespExampleKey = btn.getAttribute('data-resp-ex');
        renderEndpointPage(item);
      });
    });

    elDocsRoot.querySelector('[data-copy-resp-ex]')?.addEventListener('click', (e) => {
      const resp = deref(op.responses[state.selectedRespStatus]);
      const ex = resp?.content?.['application/json']?.examples?.[activeRespExKey];
      if (ex) copyText(JSON.stringify(ex.value, null, 2), e.currentTarget);
    });

    // Playground live input bindings
    elDocsRoot.querySelectorAll('[data-pg-path]').forEach((inp) => {
      inp.addEventListener('input', () => {
        state.playgroundValues.path[inp.getAttribute('data-pg-path')] = inp.value;
        updateCodeSnippetBox();
      });
    });

    elDocsRoot.querySelectorAll('[data-pg-query]').forEach((inp) => {
      inp.addEventListener('input', () => {
        state.playgroundValues.query[inp.getAttribute('data-pg-query')] = inp.value;
        updateCodeSnippetBox();
      });
    });

    $('#pg-body-input')?.addEventListener('input', (e) => {
      state.playgroundValues.body = e.target.value;
      updateCodeSnippetBox();
    });

    $('#pg-format-btn')?.addEventListener('click', () => {
      const ta = $('#pg-body-input');
      if (!ta) return;
      try {
        const parsed = JSON.parse(ta.value);
        ta.value = JSON.stringify(parsed, null, 2);
        state.playgroundValues.body = ta.value;
        updateCodeSnippetBox();
      } catch {
        // leave as-is if invalid JSON
      }
    });

    $('#pg-send-btn')?.addEventListener('click', () => executePlaygroundRequest(item));
  }

  async function executePlaygroundRequest(item) {
    const sendBtn = $('#pg-send-btn');
    const out = $('#pg-response-container');
    if (!sendBtn || !out) return;

    const url = buildResolvedUrl(item);
    const headers = { Accept: 'application/json' };
    if (state.token) headers.Authorization = `Bearer ${state.token}`;

    const fetchOpts = { method: item.method, headers };
    const isMultipart = state.selectedReqContentType === 'multipart/form-data';

    if (item.op.requestBody && !['GET', 'HEAD'].includes(item.method)) {
      if (isMultipart) {
        const fileInp = $('#pg-file-input');
        const fd = new FormData();
        if (fileInp?.files?.[0]) fd.append('file', fileInp.files[0]);
        fetchOpts.body = fd;
      } else if (state.playgroundValues.body.trim()) {
        headers['Content-Type'] = 'application/json';
        fetchOpts.body = state.playgroundValues.body;
      }
    }

    sendBtn.disabled = true;
    sendBtn.textContent = 'Sending…';
    const start = performance.now();

    try {
      const res = await fetch(url, fetchOpts);
      const ms = Math.round(performance.now() - start);
      const rawText = await res.text();
      let parsed = null;
      try { parsed = JSON.parse(rawText); } catch {}

      const statusClass = res.status >= 200 && res.status < 300 ? 's-2xx' : (res.status >= 400 && res.status < 500 ? 's-4xx' : 's-5xx');
      const capturedToken = parsed?.data?.token || parsed?.token || null;
      const capturedUser = parsed?.data?.user?.username || '';

      out.innerHTML = `
        <div class="live-response-box">
          <div class="live-meta-bar">
            <span class="status-tab active ${statusClass}">HTTP ${res.status} ${escapeHtml(res.statusText)}</span>
            <span style="font-family:var(--font-mono); color:var(--text-muted);">${ms} ms · ${rawText.length} B</span>
          </div>
          ${capturedToken ? `
            <div class="token-capture-banner">
              <span>JWT token detected in response!</span>
              <button class="btn btn-primary btn-sm" id="pg-save-token-btn">Use Token</button>
            </div>
          ` : ''}
          <div class="code-card">
            <div class="code-card-head">
              <span>Live Response Body</span>
              <button class="code-copy-btn" id="pg-copy-live">Copy</button>
            </div>
            <pre class="code-pre" tabindex="0">${parsed ? highlightJson(parsed) : escapeHtml(rawText || '(empty response)')}</pre>
          </div>
        </div>
      `;

      $('#pg-copy-live')?.addEventListener('click', (e) => {
        copyText(parsed ? JSON.stringify(parsed, null, 2) : rawText, e.currentTarget);
      });

      $('#pg-save-token-btn')?.addEventListener('click', () => {
        setAuthToken(capturedToken, capturedUser);
        const b = $('#pg-save-token-btn');
        if (b) { b.textContent = 'Authorized ✓'; b.disabled = true; }
      });
    } catch (err) {
      out.innerHTML = `
        <div class="live-response-box">
          <div class="modal-msg err" style="display:block;">
            Request failed: ${escapeHtml(err.message)}. Check CORS, network connectivity, or try switching the Server URL in the top bar.
          </div>
        </div>
      `;
    } finally {
      sendBtn.disabled = false;
      sendBtn.textContent = 'Send Request →';
    }
  }

  // --------------------------------------------------------------------------
  // Navigation & View Switching
  // --------------------------------------------------------------------------
  function navigateTo(target, pushHash = true) {
    state.activePage = target;
    if (state.viewMode !== 'docs') switchViewMode('docs');

    if (target === 'overview') {
      renderOverview();
      if (pushHash) history.replaceState(null, '', '#overview');
    } else if (target === 'schemas') {
      renderSchemasPage();
      if (pushHash) history.replaceState(null, '', '#schemas');
    } else {
      const item = state.operations.find((o) => o.id === target);
      if (item) {
        initEndpointState(item);
        renderEndpointPage(item);
        if (pushHash) history.replaceState(null, '', `#op/${item.id}`);
      } else {
        state.activePage = 'overview';
        renderOverview();
      }
    }
    renderSidebar();
    window.scrollTo({ top: 0, behavior: 'instant' });
  }

  function closeMobileSidebar() {
    elSidebar.classList.remove('open');
    $('#sidebar-backdrop')?.classList.remove('open');
  }

  function switchViewMode(mode) {
    state.viewMode = mode;
    document.body.classList.toggle('swagger-mode', mode === 'swagger');
    closeMobileSidebar();
    document.querySelectorAll('[data-view-mode]').forEach((b) => {
      b.classList.toggle('active', b.getAttribute('data-view-mode') === mode);
    });
    if (mode === 'swagger') {
      elDocsRoot.style.display = 'none';
      elSwaggerWrapper.classList.add('visible');
      mountSwaggerUi();
    } else {
      elSwaggerWrapper.classList.remove('visible');
      elDocsRoot.style.display = 'block';
    }
  }

  function mountSwaggerUi() {
    if (state.swaggerMounted) return;
    state.swaggerMounted = true;
    const mount = () => {
      if (!window.SwaggerUIBundle) return;
      const ui = window.SwaggerUIBundle({
        url: 'openapi.json',
        dom_id: '#swagger-ui',
        deepLinking: true,
        presets: [window.SwaggerUIBundle.presets.apis, window.SwaggerUIStandalonePreset],
        layout: 'BaseLayout',
        persistAuthorization: true,
        docExpansion: 'list',
        defaultModelsExpandDepth: 1
      });
      if (state.token && ui?.preauthorizeApiKey) {
        ui.preauthorizeApiKey('BearerAuth', state.token);
      }
    };

    if (window.SwaggerUIBundle) {
      mount();
      return;
    }

    const css = document.createElement('link');
    css.rel = 'stylesheet';
    css.href = 'https://cdnjs.cloudflare.com/ajax/libs/swagger-ui/5.11.0/swagger-ui.min.css';
    document.head.appendChild(css);

    const s1 = document.createElement('script');
    s1.src = 'https://cdnjs.cloudflare.com/ajax/libs/swagger-ui/5.11.0/swagger-ui-bundle.js';
    s1.onload = () => {
      const s2 = document.createElement('script');
      s2.src = 'https://cdnjs.cloudflare.com/ajax/libs/swagger-ui/5.11.0/swagger-ui-standalone-preset.js';
      s2.onload = mount;
      document.body.appendChild(s2);
    };
    document.body.appendChild(s1);
  }

  // --------------------------------------------------------------------------
  // Authorize / Quick Login Modal
  // --------------------------------------------------------------------------
  function openAuthModal() {
    $('#jwt-input').value = state.token;
    $('#auth-modal-msg').className = 'modal-msg';
    $('#auth-modal-msg').textContent = '';
    elAuthModal.classList.add('open');
  }

  function closeAuthModal() {
    elAuthModal.classList.remove('open');
  }

  async function handleQuickLogin(e) {
    e.preventDefault();
    const login = $('#login-identifier').value.trim();
    const password = $('#login-password').value;
    const msgEl = $('#auth-modal-msg');
    const submitBtn = $('#quick-login-submit');

    if (!login || !password) {
      msgEl.className = 'modal-msg err';
      msgEl.textContent = 'Enter both email/username and password.';
      return;
    }

    submitBtn.disabled = true;
    submitBtn.textContent = 'Signing in…';
    try {
      const res = await fetch(`${getCurrentBaseUrl()}/auth/login`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ email: login, password })
      });
      const json = await res.json();
      const token = json?.data?.token || json?.token;
      if (res.ok && token) {
        const uname = json?.data?.user?.username || login;
        setAuthToken(token, uname);
        $('#jwt-input').value = token;
        msgEl.className = 'modal-msg ok';
        msgEl.textContent = `Signed in as @${uname}. Bearer token saved for all requests!`;
        setTimeout(closeAuthModal, 900);
      } else {
        msgEl.className = 'modal-msg err';
        msgEl.textContent = json?.message || `Login failed (HTTP ${res.status}).`;
      }
    } catch (err) {
      msgEl.className = 'modal-msg err';
      msgEl.textContent = `Network error: ${err.message}`;
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Sign In & Save Token';
    }
  }

  // --------------------------------------------------------------------------
  // Bootstrap
  // --------------------------------------------------------------------------
  async function init() {
    const rawTheme = localStorage.getItem(STORAGE_THEME_KEY);
    const savedTheme = rawTheme === 'light' || rawTheme === 'dark' ? rawTheme : 'dark';
    applyTheme(savedTheme);
    updateAuthButton();

    // Wire static controls
    elThemeBtn.addEventListener('click', () => {
      const cur = document.documentElement.getAttribute('data-theme') || 'dark';
      applyTheme(cur === 'dark' ? 'light' : 'dark');
    });

    $('#mobile-menu-btn').addEventListener('click', () => {
      const opening = !elSidebar.classList.contains('open');
      elSidebar.classList.toggle('open', opening);
      $('#sidebar-backdrop')?.classList.toggle('open', opening);
    });

    $('#sidebar-backdrop')?.addEventListener('click', closeMobileSidebar);

    elAuthBtn.addEventListener('click', openAuthModal);
    $('#auth-modal-close').addEventListener('click', closeAuthModal);
    elAuthModal.addEventListener('click', (e) => {
      if (e.target === elAuthModal) closeAuthModal();
    });

    $('#quick-login-form').addEventListener('submit', handleQuickLogin);
    $('#save-jwt-btn').addEventListener('click', () => {
      const raw = $('#jwt-input').value.trim().replace(/^Bearer\s+/i, '');
      setAuthToken(raw, '');
      closeAuthModal();
    });
    $('#clear-jwt-btn').addEventListener('click', () => {
      setAuthToken('', '');
      $('#jwt-input').value = '';
      closeAuthModal();
    });

    document.querySelectorAll('[data-view-mode]').forEach((btn) => {
      btn.addEventListener('click', () => switchViewMode(btn.getAttribute('data-view-mode')));
    });

    elSearchInput.addEventListener('input', (e) => {
      state.searchQuery = e.target.value;
      renderSidebar();
    });

    document.querySelectorAll('[data-method-filter]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.methodFilter = btn.getAttribute('data-method-filter');
        document.querySelectorAll('[data-method-filter]').forEach((b) => b.classList.toggle('active', b === btn));
        renderSidebar();
      });
    });

    document.querySelectorAll('[data-auth-filter]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.authFilter = btn.getAttribute('data-auth-filter');
        document.querySelectorAll('[data-auth-filter]').forEach((b) => b.classList.toggle('active', b === btn));
        renderSidebar();
      });
    });

    // Keyboard shortcuts: Cmd/Ctrl+K or '/' focuses search, Escape closes modal
    document.addEventListener('keydown', (e) => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        elSearchInput.focus();
      } else if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
        e.preventDefault();
        elSearchInput.focus();
      } else if (e.key === 'Escape') {
        closeAuthModal();
        closeMobileSidebar();
      }
    });

    elHealthBadge.addEventListener('click', checkApiHealth);

    // Fetch OpenAPI Spec
    try {
      const res = await fetch('openapi.json', { cache: 'no-cache' });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      state.spec = await res.json();
    } catch (err) {
      elDocsRoot.innerHTML = `<div class="overview-container"><h2>Failed to load openapi.json</h2><p style="color:var(--err-fg)">${escapeHtml(err.message)}</p></div>`;
      return;
    }

    // Populate server selector (include current-host relative API URL if served from hapifyme)
    const servers = [...(state.spec.servers || [])];
    const relativeApiUrl = new URL('../', window.location.href).href.replace(/\/+$/, '');
    if (!servers.some((s) => s.url.replace(/\/+$/, '') === relativeApiUrl)) {
      servers.splice(1, 0, { url: relativeApiUrl, description: 'Current Host' });
    }
    elServerSelect.innerHTML = servers.map((s) => {
      let hostLabel = s.url;
      try { hostLabel = new URL(s.url).host; } catch {}
      return `<option value="${escapeHtml(s.url)}" title="${escapeHtml(s.url)}">${escapeHtml(s.description)} (${escapeHtml(hostLabel)})</option>`;
    }).join('');
    state.selectedServer = servers[0]?.url || '';
    elServerSelect.value = state.selectedServer;
    elServerSelect.addEventListener('change', () => {
      state.selectedServer = elServerSelect.value;
      checkApiHealth();
      if (state.activePage !== 'overview' && state.activePage !== 'schemas') {
        updateCodeSnippetBox();
      }
    });

    // Index operations grouped by OpenAPI tags
    const orderedTags = (state.spec.tags || []).map((t) => t.name);
    orderedTags.forEach((t) => state.tagsMap.set(t, []));

    const methodOrder = ['get', 'post', 'put', 'patch', 'delete'];
    for (const [pathStr, pathItem] of Object.entries(state.spec.paths || {})) {
      for (const m of methodOrder) {
        if (!pathItem[m]) continue;
        const op = pathItem[m];
        const tag = op.tags?.[0] || 'General';
        if (!state.tagsMap.has(tag)) state.tagsMap.set(tag, []);
        const item = {
          id: slugOpId(m, pathStr),
          method: m.toUpperCase(),
          path: pathStr,
          tag,
          op
        };
        state.operations.push(item);
        state.tagsMap.get(tag).push(item);
      }
    }

    // Handle initial hash route
    const handleHash = () => {
      const h = window.location.hash || '#overview';
      if (h === '#schemas') navigateTo('schemas', false);
      else if (h.startsWith('#op/')) navigateTo(h.slice(4), false);
      else navigateTo('overview', false);
    };

    window.addEventListener('hashchange', handleHash);
    handleHash();
    checkApiHealth();

    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('./sw.js', { scope: './' }).catch(() => {
        // Service Worker registration is best-effort
      });
    }
  }

  document.addEventListener('DOMContentLoaded', init);
})();
