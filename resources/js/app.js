import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import i18n, {
  LANGUAGES,
  formatCurrency,
  formatCompact,
  formatDate,
  formatDateTime,
  formatTime,
  formatNumber,
} from './i18n.js';
import './pwa.js';

window.Alpine = Alpine;
Alpine.plugin(collapse);

// ─── localStorage helpers (espelham o persist do zustand) ───────────────────
function load(key, fallback) {
  try {
    const raw = localStorage.getItem(key);
    if (!raw) return fallback;
    const parsed = JSON.parse(raw);
    // zustand persist embrulha o estado em { state, version }
    return parsed && parsed.state ? parsed.state : parsed;
  } catch (_) {
    return fallback;
  }
}
function save(key, state) {
  try {
    localStorage.setItem(key, JSON.stringify({ state, version: 0 }));
  } catch (_) {}
}

const AN = window.AN || {};

// ─── i18n magics ─────────────────────────────────────────────────────────────
// Cada magic toca o `ui.lang` reativo para que x-text/x-bind reavaliem quando o
// idioma muda (mantém a UI inteira reativa à troca de língua).
Alpine.magic('t', () => (key, params) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return i18n.t(key, params);
});
Alpine.magic('currency', () => (value) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatCurrency(value, i18n.lang);
});
Alpine.magic('compact', () => (value) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatCompact(value, i18n.lang);
});
Alpine.magic('date', () => (iso) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatDate(iso, i18n.lang);
});
Alpine.magic('datetime', () => (iso) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatDateTime(iso, i18n.lang);
});
Alpine.magic('time', () => (iso) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatTime(iso, i18n.lang);
});
Alpine.magic('number', () => (value) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatNumber(value, i18n.lang);
});
Alpine.magic('percent', () => (value, digits) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatPercent(value, i18n.lang, digits);
});
Alpine.magic('volume', () => (value) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatCompact(value, i18n.lang);
});
Alpine.magic('tArray', () => (key) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return i18n.tArray(key);
});
Alpine.magic('lang', () => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return i18n.lang;
});
// Atalho: chama qualquer função de window.anHelpers reagindo ao idioma.
Alpine.magic('anH', () => (name, ...args) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  const fn = window.anHelpers && window.anHelpers[name];
  return typeof fn === 'function' ? fn(...args) : undefined;
});

// ─── UI store — chave: an-ui (tema, sidebar, toasts, cookies) ────────────────
let toastId = 0;
const savedUi = load('an-ui', {});
Alpine.store('ui', {
  darkMode: savedUi.darkMode ?? false,
  sidebarCollapsed: savedUi.sidebarCollapsed ?? false,
  sidebarMobileOpen: false,
  toasts: [],
  cookiesAccepted: savedUi.cookiesAccepted ?? false,
  showCookieBanner: false,
  lang: i18n.lang,

  init() {
    this.applyTheme();
    Alpine.effect(() => {
      this.darkMode;
      this.applyTheme();
      save('an-ui', {
        darkMode: this.darkMode,
        sidebarCollapsed: this.sidebarCollapsed,
        cookiesAccepted: this.cookiesAccepted,
      });
    });
    document.addEventListener('i18n:changed', (e) => {
      this.lang = e.detail.lang;
    });
    if (!this.cookiesAccepted) {
      setTimeout(() => this.openCookieBanner(), 800);
    }
  },
  applyTheme() {
    const root = document.documentElement;
    if (this.darkMode) root.classList.add('dark');
    else root.classList.remove('dark');
  },
  toggleDarkMode() {
    this.darkMode = !this.darkMode;
  },
  setDarkMode(v) {
    this.darkMode = v;
  },
  toggleSidebar() {
    this.sidebarCollapsed = !this.sidebarCollapsed;
  },
  toggleSidebarMobile(v) {
    this.sidebarMobileOpen = v !== undefined ? v : !this.sidebarMobileOpen;
  },
  setLang(lang) {
    i18n.setLang(lang);
    this.lang = lang;
  },
  get languages() {
    return LANGUAGES;
  },
  get currentLanguage() {
    return LANGUAGES.find((l) => l.code === this.lang) || LANGUAGES[0];
  },

  notify(message, type = 'info', duration = 4000) {
    const id = ++toastId;
    this.toasts.push({ id, message, type, duration });
    setTimeout(() => this.dismissToast(id), duration);
  },
  notifySuccess(m) {
    this.notify(m, 'success');
  },
  notifyError(m) {
    this.notify(m, 'error');
  },
  notifyWarning(m) {
    this.notify(m, 'warning');
  },
  dismissToast(id) {
    const i = this.toasts.findIndex((t) => t.id === id);
    if (i !== -1) this.toasts.splice(i, 1);
  },
  acceptCookies() {
    this.cookiesAccepted = true;
    this.showCookieBanner = false;
  },
  declineCookies() {
    this.cookiesAccepted = false;
    this.showCookieBanner = false;
  },
  openCookieBanner() {
    this.showCookieBanner = true;
  },
  closeCookieBanner() {
    this.showCookieBanner = false;
  },
});

// ─── Auth store — chave: an-auth (demo analista@prisma.com / demo123) ────────
Alpine.store('auth', {
  user: load('an-auth', { user: null }).user ?? null,

  init() {
    if (AN.user && !this.user) {
      this.user = AN.user;
    }
    Alpine.effect(() => {
      this.user;
      save('an-auth', { user: this.user });
    });
  },
  get isAuthenticated() {
    return this.user !== null;
  },
  setUser(user) {
    this.user = user;
  },
  logout() {
    this.user = null;
  },
  updateProfile(patch) {
    if (!this.user) return;
    this.user = { ...this.user, ...patch };
  },
});

// ─── Explore store — chave: an-explore (janela, funil, segmento aplicado) ────
const savedExplore = load('an-explore', {});
Alpine.store('explore', {
  period: savedExplore.period ?? '30d',
  funnelSteps: savedExplore.funnelSteps ?? [...(AN.defaultFunnel || [])],
  appliedSegment: savedExplore.appliedSegment ?? null,

  init() {
    Alpine.effect(() => {
      this.period;
      this.appliedSegment;
      this.funnelSteps.length;
      save('an-explore', {
        period: this.period,
        funnelSteps: this.funnelSteps,
        appliedSegment: this.appliedSegment,
      });
    });
  },
  setPeriod(period) {
    this.period = period;
  },
  addStep(eventId) {
    if (this.funnelSteps.includes(eventId)) return;
    this.funnelSteps = [...this.funnelSteps, eventId];
  },
  removeStep(index) {
    this.funnelSteps = this.funnelSteps.filter((_, i) => i !== index);
  },
  moveStep(index, direction) {
    const steps = [...this.funnelSteps];
    const target = index + direction;
    if (target < 0 || target >= steps.length) return;
    [steps[index], steps[target]] = [steps[target], steps[index]];
    this.funnelSteps = steps;
  },
  setSteps(ids) {
    this.funnelSteps = [...ids];
  },
  resetFunnel() {
    this.funnelSteps = [...(AN.defaultFunnel || [])];
  },
  applySegment(id) {
    this.appliedSegment = id;
  },
});

// ─── Analytics store — chave: an-data (eventos/segmentos/relatórios/alertas) ─
let sequence = 0;
const nextId = (prefix) => `${prefix}-${Date.now().toString(36)}${(++sequence).toString(36)}`;
const todayIso = () => new Date().toISOString().slice(0, 10);

function seed() {
  return {
    events: (AN.events || []).map((e) => ({
      ...e,
      sparkline: [...e.sparkline],
      properties: e.properties.map((p) => ({ ...p, sample: [...p.sample] })),
    })),
    segments: (AN.segments || []).map((s) => ({ ...s, conditions: s.conditions.map((c) => ({ ...c })) })),
    reports: (AN.reports || []).map((r) => ({ ...r, recipients: [...r.recipients] })),
    alerts: (AN.alerts || []).map((a) => ({ ...a, triggers: a.triggers.map((t) => ({ ...t })) })),
  };
}

const savedData = load('an-data', {});
Alpine.store('an', {
  events: savedData.events ?? seed().events,
  segments: savedData.segments ?? seed().segments,
  reports: savedData.reports ?? seed().reports,
  alerts: savedData.alerts ?? seed().alerts,

  init() {
    Alpine.effect(() => {
      this.events.length;
      this.segments.length;
      this.reports.length;
      this.alerts.length;
      save('an-data', {
        events: this.events,
        segments: this.segments,
        reports: this.reports,
        alerts: this.alerts,
      });
    });
  },

  // ── Segmentos ──
  addSegment(data) {
    const segment = {
      ...data,
      conditions: data.conditions.map((c) => ({ ...c })),
      id: nextId('sg'),
      estimatedUsers: estimateSegment(data.conditions),
      createdAt: todayIso(),
    };
    this.segments = [segment, ...this.segments];
    return segment;
  },
  updateSegment(id, patch) {
    this.segments = this.segments.map((s) => {
      if (s.id !== id) return s;
      const next = { ...s, ...patch };
      // A audiência é recalculada sempre que as condições mudam.
      if (patch.conditions) next.estimatedUsers = estimateSegment(patch.conditions);
      return next;
    });
  },
  removeSegment(id) {
    this.segments = this.segments.filter((s) => s.id !== id);
  },
  duplicateSegment(id) {
    const source = this.segments.find((s) => s.id === id);
    if (!source) return undefined;
    const copy = {
      ...source,
      id: nextId('sg'),
      name: `${source.name} (cópia)`,
      conditions: source.conditions.map((c) => ({ ...c })),
      createdAt: todayIso(),
    };
    this.segments = [copy, ...this.segments];
    return copy;
  },

  // ── Relatórios ──
  addReport(data) {
    const report = { ...data, recipients: [...data.recipients], id: nextId('rp'), lastRunAt: todayIso() };
    this.reports = [report, ...this.reports];
    return report;
  },
  updateReport(id, patch) {
    this.reports = this.reports.map((r) => (r.id === id ? { ...r, ...patch } : r));
  },
  removeReport(id) {
    this.reports = this.reports.filter((r) => r.id !== id);
  },
  runReport(id) {
    this.reports = this.reports.map((r) => (r.id === id ? { ...r, lastRunAt: todayIso() } : r));
  },

  // ── Alertas ──
  addAlert(data) {
    const alert = { ...data, id: nextId('al'), triggers: [] };
    this.alerts = [alert, ...this.alerts];
    return alert;
  },
  updateAlert(id, patch) {
    this.alerts = this.alerts.map((a) => (a.id === id ? { ...a, ...patch } : a));
  },
  removeAlert(id) {
    this.alerts = this.alerts.filter((a) => a.id !== id);
  },
  toggleAlert(id) {
    this.alerts = this.alerts.map((a) => (a.id === id ? { ...a, active: !a.active } : a));
  },

  reset() {
    const fresh = seed();
    this.events = fresh.events;
    this.segments = fresh.segments;
    this.reports = fresh.reports;
    this.alerts = fresh.alerts;
  },

  // ── Lookups ──
  segmentById(id) {
    return this.segments.find((s) => s.id === id) ?? null;
  },
  reportById(id) {
    return this.reports.find((r) => r.id === id) ?? null;
  },
  alertById(id) {
    return this.alerts.find((a) => a.id === id) ?? null;
  },
  eventById(id) {
    return this.events.find((e) => e.id === id) ?? null;
  },
});

// ═══ window.anHelpers — porte de src/data/query.ts + src/lib/metrics.ts ═════
const PERIODS = AN.periods || ['7d', '30d', '90d'];
const ACTIVE_USERS = AN.activeUsers || { '7d': 0, '30d': 1, '90d': 0 };
const SESSIONS_30D = AN.sessions30d || 1;

const round1 = (v) => Math.round(v * 10) / 10;

function periodDays(period) {
  return period === '7d' ? 7 : period === '30d' ? 30 : 90;
}
/** Últimos N dias da série. */
function windowOf(points, period) {
  return points.slice(-periodDays(period));
}
/** Janela imediatamente anterior, do mesmo tamanho — base das variações. */
function previousWindowOf(points, period) {
  const n = periodDays(period);
  return points.slice(Math.max(0, points.length - n * 2), points.length - n);
}
function sumOf(points) {
  return points.reduce((acc, p) => acc + p.value, 0);
}
/** Variação percentual da janela contra a anterior. */
function deltaOf(points, period) {
  const now = sumOf(windowOf(points, period));
  const before = sumOf(previousWindowOf(points, period));
  if (!before) return 0;
  return round1(((now - before) / before) * 100);
}

// ---- KPIs -------------------------------------------------------------------
function activeUsers(period) {
  return ACTIVE_USERS[period];
}
function sessionsTotal(period) {
  return sumOf(windowOf(AN.sessionsSeries || [], period));
}
function signupsTotal(period) {
  return sumOf(windowOf(AN.signupsSeries || [], period));
}
function upgradesTotal(period) {
  return sumOf(windowOf(AN.upgradesSeries || [], period));
}
function revenueTotal(period) {
  return sumOf(windowOf(AN.revenueSeries || [], period));
}
/** Cadastros que viraram plano pago na janela, em %. */
function conversionRate(period) {
  const signups = signupsTotal(period);
  if (!signups) return 0;
  return round1((upgradesTotal(period) / signups) * 100);
}
function avgSessionsPerUser(period) {
  return round1(sessionsTotal(period) / activeUsers(period));
}
/** Ticket médio das contratações da janela. */
function avgTicket(period) {
  const upgrades = upgradesTotal(period);
  if (!upgrades) return 0;
  return Math.round(revenueTotal(period) / upgrades);
}
function dauSeries(period) {
  return windowOf(AN.dauSeries || [], period);
}
function sessionsSeries(period) {
  return windowOf(AN.sessionsSeries || [], period);
}
function revenueSeries(period) {
  return windowOf(AN.revenueSeries || [], period);
}
function signupsSeries(period) {
  return windowOf(AN.signupsSeries || [], period);
}

// ---- Eventos ----------------------------------------------------------------
function eventById(list, id) {
  return list.find((e) => e.id === id);
}
function filterEvents(list, f = {}) {
  const term = (f.search ?? '').trim().toLowerCase();
  return list.filter((e) => {
    if (f.category && f.category !== 'all' && e.category !== f.category) return false;
    if (!term) return true;
    return e.name.toLowerCase().includes(term) || e.label.toLowerCase().includes(term);
  });
}
function topEvents(list, n = 6) {
  return [...list].sort((a, b) => b.volume - a.volume).slice(0, n);
}
/** Volume total ingerido na janela — usado no consumo do plano. */
function totalVolume(list, period) {
  const base = list.reduce((acc, e) => acc + e.volume, 0);
  return Math.round((base / 30) * periodDays(period));
}
/** Escala um número de 30 dias para a janela pedida. */
function scaleToPeriod(value, period) {
  return Math.round((value * sessionsTotal(period)) / SESSIONS_30D);
}
function topPages(period) {
  return (AN.topPagesBase || []).map((p) => ({
    ...p,
    views: scaleToPeriod(p.views, period),
    uniques: Math.min(activeUsers(period), scaleToPeriod(p.uniques, period)),
  }));
}
function trafficSources(period) {
  return (AN.trafficSourcesBase || []).map((s) => ({ ...s, sessions: scaleToPeriod(s.sessions, period) }));
}

// ---- Funil ------------------------------------------------------------------
/**
 * Monta o funil na ordem escolhida. Cada etapa é limitada pelos usuários únicos
 * do próprio evento e pelos que sobreviveram à etapa anterior, então o funil
 * nunca mostra mais gente do que existe na base.
 */
function buildFunnel(list, ids) {
  const delays = AN.stepDelayMinutes || {};
  const steps = [];
  let previous = 0;
  ids.forEach((id, index) => {
    const event = eventById(list, id);
    if (!event) return;
    const users =
      index === 0 ? event.uniqueUsers : Math.min(Math.round(previous * 0.97), event.uniqueUsers);
    const dropoff = index === 0 || previous === 0 ? 0 : round1(((previous - users) / previous) * 100);
    steps.push({
      eventId: id,
      label: event.label,
      users,
      dropoff,
      avgMinutes: index === 0 ? 0 : delays[id] ?? 30,
    });
    previous = users;
  });
  return steps;
}
/** Conversão da primeira à última etapa, em %. */
function funnelConversion(steps) {
  if (steps.length < 2 || !steps[0].users) return 0;
  return round1((steps[steps.length - 1].users / steps[0].users) * 100);
}
/** Etapa com a maior perda — o gargalo que o time precisa atacar. */
function worstStep(steps) {
  return steps.slice(1).sort((a, b) => b.dropoff - a.dropoff)[0];
}
/** Tempo total mediano do funil, em minutos. */
function funnelMinutes(steps) {
  return steps.reduce((acc, s) => acc + s.avgMinutes, 0);
}

// ---- Coortes ----------------------------------------------------------------
/** Curva média ponderada pelo tamanho das coortes que observaram a semana. */
function retentionCurve(rows) {
  const weeks = Math.max(...rows.map((r) => r.retention.length));
  const curve = [];
  for (let w = 0; w < weeks; w++) {
    let weighted = 0;
    let size = 0;
    rows.forEach((r) => {
      if (r.retention[w] === undefined) return;
      weighted += r.retention[w] * r.size;
      size += r.size;
    });
    curve.push(size ? round1(weighted / size) : 0);
  }
  return curve;
}
/** Usuários ainda ativos em cada célula da matriz. */
function cohortUsers(row, week) {
  const pct = row.retention[week];
  if (pct === undefined) return 0;
  return Math.round((row.size * pct) / 100);
}
function cohortTotalUsers(rows) {
  return rows.reduce((acc, r) => acc + r.size, 0);
}
/** 0..1 para pintar a célula da matriz por intensidade. */
function cellIntensity(pct) {
  return Math.min(1, Math.max(0, pct / 100));
}
/** Cor da célula da matriz — grid + divs, sem heatmap de biblioteca. */
function cohortCellColor(pct) {
  if (pct === undefined || pct === null) return 'transparent';
  const alpha = 0.08 + cellIntensity(pct) * 0.82;
  return `rgba(70, 95, 255, ${alpha.toFixed(3)})`;
}

// ---- Sparkline --------------------------------------------------------------
/**
 * Gráfico em miniatura em SVG puro — leve o bastante para ficar dentro de uma
 * célula de tabela. Devolve os dois paths e a cor (verde/vermelho conforme a
 * tendência, quando nenhuma é informada).
 */
function sparkline(points, width = 96, height = 28, color = null) {
  if (!Array.isArray(points) || points.length < 2) return { line: '', area: '', stroke: '#465fff' };
  const min = Math.min(...points);
  const max = Math.max(...points);
  const span = max - min || 1;
  const stepX = width / (points.length - 1);
  const coords = points.map((v, i) => {
    const x = i * stepX;
    const y = height - ((v - min) / span) * (height - 4) - 2;
    return `${x.toFixed(1)},${y.toFixed(1)}`;
  });
  const stroke = color ?? (points[points.length - 1] >= points[0] ? '#12b76a' : '#f04438');
  const line = `M${coords.join(' L')}`;
  return { line, area: `${line} L${width},${height} L0,${height} Z`, stroke };
}

// ---- Segmentos --------------------------------------------------------------
function segmentById(list, id) {
  return list.find((s) => s.id === id);
}
function conditionHash(c) {
  const s = `${c.property}|${c.operator}|${c.value}`;
  let h = 7;
  for (let i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) >>> 0;
  return h;
}
/**
 * Estimativa determinística da audiência de um segmento: cada condição corta uma
 * fatia previsível da base, e o resultado nunca ultrapassa os usuários ativos de
 * 30 dias.
 */
function estimateSegment(conditions) {
  const base = ACTIVE_USERS['30d'];
  if (conditions.length === 0) return base;
  const factor = conditions.reduce((acc, c) => acc * (0.22 + (conditionHash(c) % 55) / 100), 1);
  return Math.max(40, Math.round(base * factor));
}
/** Participação do segmento na base ativa, em %. */
function segmentShare(segment) {
  return round1((segment.estimatedUsers / ACTIVE_USERS['30d']) * 100);
}

// ---- Relatórios e alertas ---------------------------------------------------
function reportById(list, id) {
  return list.find((r) => r.id === id);
}
function scheduledReports(list) {
  return list.filter((r) => r.schedule !== 'nenhum');
}
function alertById(list, id) {
  return list.find((a) => a.id === id);
}
function activeAlerts(list) {
  return list.filter((a) => a.active);
}
function totalTriggers(list) {
  return list.reduce((acc, a) => acc + a.triggers.length, 0);
}
/** Disparos de todas as regras, do mais recente para o mais antigo. */
function triggerHistory(list) {
  return list
    .flatMap((rule) => rule.triggers.map((t) => ({ rule, at: t.at, value: t.value })))
    .sort((a, b) => (a.at < b.at ? 1 : -1));
}
function metricUnit(key) {
  const found = (AN.metrics || []).find((m) => m.key === key);
  return found ? found.unit : 'number';
}

// ---- metrics.ts -------------------------------------------------------------
const CHART_LOCALE = { 'pt-BR': 'pt-BR', en: 'en-US', es: 'es-ES' };

/** Dia/mês numérico — curto o bastante para o eixo X de 90 pontos. */
function formatDayMonth(iso, lang = 'pt-BR') {
  const locale = CHART_LOCALE[lang] ?? CHART_LOCALE['pt-BR'];
  return new Intl.DateTimeFormat(locale, { day: '2-digit', month: '2-digit' }).format(new Date(iso));
}
/** Percentual com no máximo uma casa: 4,2% */
function formatPercent(value, lang = 'pt-BR', digits = 1) {
  const rounded = Number(Number(value).toFixed(digits ?? 1));
  return `${formatNumber(rounded, lang)}%`;
}
/** Duração curta a partir de segundos: 214 -> "3m34s". */
function formatSeconds(seconds) {
  const m = Math.floor(seconds / 60);
  const s = Math.round(seconds % 60);
  if (m === 0) return `${s}s`;
  return `${m}m${String(s).padStart(2, '0')}s`;
}
/** Duração a partir de minutos: 1980 -> "1d9h", 96 -> "1h36". */
function formatMinutes(minutes) {
  if (minutes <= 0) return '—';
  const d = Math.floor(minutes / 1440);
  const h = Math.floor((minutes % 1440) / 60);
  const m = Math.round(minutes % 60);
  if (d > 0) return h > 0 ? `${d}d${h}h` : `${d}d`;
  if (h > 0) return m > 0 ? `${h}h${String(m).padStart(2, '0')}` : `${h}h`;
  return `${m}min`;
}
/** Valor de uma métrica formatado conforme a unidade declarada em METRICS. */
function formatMetricValue(value, unit, lang = 'pt-BR') {
  if (unit === 'percent') return formatPercent(value, lang);
  if (unit === 'currency') return formatCurrency(value, lang);
  return formatNumber(value, lang);
}
/** Volume grande, sempre compacto: 1284310 -> "1,3 mi". */
function formatVolume(value, lang = 'pt-BR') {
  return formatCompact(value, lang);
}

window.anHelpers = {
  PERIODS,
  round1,
  periodDays,
  windowOf,
  previousWindowOf,
  sumOf,
  deltaOf,
  activeUsers,
  sessionsTotal,
  signupsTotal,
  upgradesTotal,
  revenueTotal,
  conversionRate,
  avgSessionsPerUser,
  avgTicket,
  dauSeries,
  sessionsSeries,
  revenueSeries,
  signupsSeries,
  eventById,
  filterEvents,
  topEvents,
  totalVolume,
  topPages,
  trafficSources,
  buildFunnel,
  funnelConversion,
  worstStep,
  funnelMinutes,
  retentionCurve,
  cohortUsers,
  cohortTotalUsers,
  cellIntensity,
  cohortCellColor,
  sparkline,
  segmentById,
  estimateSegment,
  segmentShare,
  reportById,
  scheduledReports,
  alertById,
  activeAlerts,
  totalTriggers,
  triggerHistory,
  metricUnit,
  formatDayMonth,
  formatSeconds,
  formatMinutes,
  formatCurrency: (v) => formatCurrency(v, i18n.lang),
  formatCompact: (v) => formatCompact(v, i18n.lang),
  formatNumber: (v) => formatNumber(v, i18n.lang),
  formatPercent: (v, digits) => formatPercent(v, i18n.lang, digits),
  formatVolume: (v) => formatVolume(v, i18n.lang),
  formatMetricValue: (v, unit) => formatMetricValue(v, unit, i18n.lang),
  formatDate: (iso) => formatDate(iso, i18n.lang),
  formatDateTime: (iso) => formatDateTime(iso, i18n.lang),
  formatTime: (iso) => formatTime(iso, i18n.lang),
};

// Base compartilhada com os gráficos ApexCharts (tema claro/escuro).
window.anChartBase = function (dark) {
  const fg = dark ? '#98a2b3' : '#667085';
  const grid = dark ? '#1f2937' : '#e4e7ec';
  return {
    chart: { fontFamily: 'Outfit, sans-serif', foreColor: fg, toolbar: { show: false }, zoom: { enabled: false } },
    colors: ['#465fff', '#12b76a', '#f79009', '#f04438', '#0ba5ec'],
    grid: { borderColor: grid, strokeDashArray: 4 },
    tooltip: { theme: dark ? 'dark' : 'light' },
    legend: { labels: { colors: fg } },
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 2 },
  };
};

// Aplica as traduções estáticas do DOM assim que o Alpine sobe.
document.addEventListener('alpine:initialized', () => i18n.applyDom(document));

Alpine.start();
