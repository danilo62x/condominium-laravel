import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import ApexCharts from 'apexcharts';
import i18n, {
  LANGUAGES,
  formatCurrency,
  formatCompact,
  formatDateTime,
  formatDate,
  formatTime,
  formatNumber,
  formatDuration,
  competenceMonth,
  fractionPercent,
} from './i18n.js';
import './pwa.js';

window.Alpine = Alpine;

// ─── Magics do Alpine expostos como globais ─────────────────────────────────
// As fábricas de página (dashboardPage(), duesPage(), …) são funções declaradas
// num <script>, fora do escopo de expressão do Alpine — que é onde o with(scope)
// coloca os magics. O Alpine injeta os magics no OBJETO DE DADOS
// (injectMagics), não no window, então um `$store` ou `$t` nu dentro dessas
// funções seria ReferenceError. Espelhamos os magics em window para que elas
// continuem legíveis. Alpine.store() devolve o mesmo proxy reativo do magic,
// então os getters que leem daqui continuam reativos.
window.$store = new Proxy(
  {},
  { get: (_target, name) => (typeof name === 'string' ? Alpine.store(name) : undefined) }
);
const registerMagic = Alpine.magic.bind(Alpine);
Alpine.magic = (name, callback) => {
  registerMagic(name, callback);
  Object.defineProperty(window, `$${name}`, { configurable: true, get: () => callback() });
};

Alpine.plugin(collapse);
window.ApexCharts = ApexCharts;

// ─── localStorage helpers (espelham o persist do zustand) ───────────────────
function load(key, fallback) {
  try {
    const raw = localStorage.getItem(key);
    if (!raw) return fallback;
    const parsed = JSON.parse(raw);
    // o persist do zustand embrulha o estado em { state, version }
    return parsed && parsed.state ? parsed.state : parsed;
  } catch (_) {
    return fallback;
  }
}
function save(key, state, version = 0) {
  try {
    localStorage.setItem(key, JSON.stringify({ state, version }));
  } catch (_) {}
}

const CD = window.CD || {};
const clone = (value) => JSON.parse(JSON.stringify(value ?? null));
const round2 = (v) => Math.round(v * 100) / 100;
const cents = (v) => Math.round(v * 100);
const nextId = (rows) => (rows.length ? Math.max(...rows.map((r) => r.id)) + 1 : 1);

// ===========================================================================
// Relógio — porte de condominium/react src/lib/clock.ts.
// ===========================================================================
const DAY_MS = 86_400_000;
const NOW = new Date();

function startOfDay(d = NOW) {
  const x = new Date(d);
  x.setHours(0, 0, 0, 0);
  return x;
}
function isoDate(d = NOW) {
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}
/** Data `YYYY-MM-DD` lida como data local (evita o -1 dia do parser UTC). */
function parseDate(date) {
  const [y, m, dd] = date.split('-').map(Number);
  return new Date(y, m - 1, dd);
}
function competenceOf(offset = 0, from = NOW) {
  const d = new Date(from.getFullYear(), from.getMonth() + offset, 1);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
}

// ===========================================================================
// Imagens — porte de condominium/react src/data/mock.ts.
// Nunca use picsum.photos: a URL é determinística por semente.
// ===========================================================================
const IMG = {
  city: ['1477959858617-67f85cf4f1df', '1496568816309-51d7c20e3b21', '1480714378408-67cf0d13bc1b'],
  work: [
    '1497366216548-37526070297c',
    '1497366811353-6870744d04b2',
    '1542744173-8e7e53415bb0',
    '1568992687947-868a62a9f521',
    '1521737711867-e3b97375f902',
    '1504384308090-c894fdcc538d',
    '1560264280-88b68371db39',
    '1486312338219-ce68d2c6f44d',
    '1521791136064-7986c2920216',
    '1560472354-b33ff0c44a43',
    '1516321318423-f06f85e504b3',
    '1600880292203-757bb62b4baf',
  ],
  people: [
    '1500648767791-00dcc994a43e',
    '1494790108377-be9c29b29330',
    '1507003211169-0a1dd7228f2d',
    '1438761681033-6461ffad8d80',
    '1633332755192-727a05c4013d',
    '1573496359142-b8d87734a5a2',
  ],
};

function imgHash(s) {
  let h = 0;
  for (let i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) >>> 0;
  return h;
}
function imgCategory(seed) {
  const s = String(seed).toLowerCase();
  if (/avatar|conselho|morador|people|person|profile|sindico|staff|team|user|zelador/.test(s)) return 'people';
  if (/coworking|escritorio|reuniao|sala|work/.test(s)) return 'work';
  return 'city';
}
function unsplash(id, w, h) {
  return `https://images.unsplash.com/photo-${id}?w=${w}&h=${h}&fit=crop&q=70&auto=format`;
}

/** URL determinística por semente — fachada, áreas comuns e avisos. */
export function cdImage(seed, w = 960, h = 640) {
  const ids = IMG[imgCategory(seed)];
  return unsplash(ids[imgHash('cd-' + String(seed)) % ids.length], w, h);
}
/** Avatar determinístico por semente. */
export function avatarUrl(seed, size = 120) {
  return unsplash(IMG.people[imgHash('cd-av-' + String(seed)) % IMG.people.length], size, size);
}
window.cdImage = cdImage;
window.avatarUrl = avatarUrl;

// ===========================================================================
// Constantes e rótulos — porte 1:1 de condominium/react src/lib/condo.ts
// ===========================================================================
const DUE_STATUSES = ['aberta', 'paga', 'vencida', 'acordo'];
const BOOKING_STATUSES = ['solicitada', 'aprovada', 'recusada', 'cancelada'];
const TICKET_STATUSES = ['aberta', 'em-andamento', 'resolvida', 'cancelada'];
const PRIORITIES = ['alta', 'media', 'baixa'];
const TICKET_KINDS = ['manutencao', 'barulho', 'seguranca', 'limpeza', 'outro'];
const NOTICE_CATEGORIES = ['manutencao', 'seguranca', 'evento', 'geral'];

const DUE_STATUS_COLOR = { aberta: 'warning', paga: 'success', vencida: 'error', acordo: 'brand' };
const BOOKING_STATUS_COLOR = { solicitada: 'warning', aprovada: 'success', recusada: 'error', cancelada: 'gray' };
const BOOKING_STATUS_CHIP = {
  solicitada: 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500',
  aprovada: 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400',
  recusada: 'bg-error-50 text-error-700 line-through dark:bg-error-500/15 dark:text-error-500',
  cancelada: 'bg-gray-100 text-gray-500 line-through dark:bg-gray-800 dark:text-gray-400',
};
const TICKET_STATUS_COLOR = { aberta: 'warning', 'em-andamento': 'brand', resolvida: 'success', cancelada: 'gray' };
const PRIORITY_COLOR = { alta: 'error', media: 'warning', baixa: 'gray' };
const PRIORITY_ICON = { alta: 'alert-triangle', media: 'alert-circle', baixa: 'info' };
const TICKET_KIND_ICON = { manutencao: 'wrench', barulho: 'volume', seguranca: 'shield', limpeza: 'broom', outro: 'inbox' };
const UNIT_KIND_ICON = { apartamento: 'home', cobertura: 'building', loja: 'store', garagem: 'car' };
const NOTICE_CATEGORY_ICON = { manutencao: 'wrench', seguranca: 'shield', evento: 'party', geral: 'megaphone' };
const NOTICE_CATEGORY_COLOR = { manutencao: 'warning', seguranca: 'error', evento: 'brand', geral: 'gray' };
const AREA_ICON = { salao: 'party', churrasqueira: 'flame', quadra: 'ball', piscina: 'droplet', coworking: 'laptop' };
const DOC_CATEGORY_ICON = { convencao: 'scale', regimento: 'clipboard', ata: 'gavel', balancete: 'pie-chart' };

/** Andar legível: 0 vira "Térreo", 3 vira "3º andar". */
function floorKey(floor) {
  return floor === 0 ? { key: 'floor.ground', params: { n: 0 } } : { key: 'floor.upper', params: { n: floor } };
}
/**
 * Texto semeado chega como `#chave` e é traduzido; o que o usuário digita
 * fica exatamente como digitou.
 */
function seededToken(text) {
  return typeof text === 'string' && text.startsWith('#') ? text.slice(1) : null;
}

// ===========================================================================
// Consultas derivadas — porte 1:1 de condominium/react src/data/query.ts
//
// Regra de ouro deste template: **nada de derivado é gravado**. `vencida`,
// os juros, o atraso da ocorrência e o quórum saem sempre daqui — nunca de um
// campo persistido.
// ===========================================================================
const SLA_DAYS = { alta: 1, media: 3, baixa: 7 };

const CDQ = {
  DAY_MS,
  DUE_STATUSES,
  BOOKING_STATUSES,
  TICKET_STATUSES,
  PRIORITIES,
  TICKET_KINDS,
  NOTICE_CATEGORIES,
  SLA_DAYS,
  DUE_STATUS_COLOR,
  BOOKING_STATUS_COLOR,
  BOOKING_STATUS_CHIP,
  TICKET_STATUS_COLOR,
  PRIORITY_COLOR,
  PRIORITY_ICON,
  TICKET_KIND_ICON,
  UNIT_KIND_ICON,
  NOTICE_CATEGORY_ICON,
  NOTICE_CATEGORY_COLOR,
  AREA_ICON,
  DOC_CATEGORY_ICON,
  floorKey,
  seededToken,
  fractionPercent,
  competenceMonth,

  // ---- Lookups ----
  unitById(list, id) {
    return list.find((u) => u.id === id);
  },
  personById(list, id) {
    return list.find((p) => p.id === id);
  },
  areaById(list, id) {
    return list.find((a) => a.id === id);
  },
  assemblyById(list, id) {
    return list.find((a) => a.id === id);
  },
  ticketById(list, id) {
    return list.find((t) => t.id === id);
  },
  ownerOf(unit, people) {
    return unit ? CDQ.personById(people, unit.ownerId) : undefined;
  },
  residentsOf(unit, people) {
    if (!unit) return [];
    return unit.residentIds.map((id) => CDQ.personById(people, id)).filter(Boolean);
  },

  // ---- Unidades e fração ideal ----
  sortUnits(list) {
    return [...list].sort(
      (a, b) => a.block.localeCompare(b.block) || a.floor - b.floor || a.code.localeCompare(b.code)
    );
  },
  fractionPpm(fraction) {
    return Math.round(fraction * 1_000_000);
  },
  fractionSumPpm(units) {
    return units.reduce((sum, u) => sum + CDQ.fractionPpm(u.fraction), 0);
  },
  fractionSumPercent(units) {
    return CDQ.fractionSumPpm(units) / 10_000;
  },
  fractionsClosed(units) {
    return CDQ.fractionSumPpm(units) === 1_000_000;
  },
  blocksOf(units) {
    return [...new Set(units.map((u) => u.block))].sort();
  },

  // ---- Rateio pela fração ideal ----
  /**
   * A cota ordinária de cada unidade é `despesa * fração`. O arredondamento
   * para centavos nunca fecha sozinho: o resíduo vai inteiro para a maior
   * fração, e a linha de conferência mostra isso.
   */
  apportion(expense, units) {
    const target = cents(expense);
    const active = units.filter((u) => u.active);
    const lines = active.map((u) => ({
      unitId: u.id,
      code: u.code,
      fraction: u.fraction,
      raw: expense * u.fraction,
      amount: Math.round(expense * u.fraction * 100) / 100,
      adjustment: 0,
    }));

    const sum = lines.reduce((acc, l) => acc + cents(l.amount), 0);
    const residue = target - sum;

    let adjustedUnitId = null;
    if (residue !== 0 && lines.length > 0) {
      const biggest = lines.reduce((a, b) => (b.fraction > a.fraction ? b : a));
      biggest.amount = round2(biggest.amount + residue / 100);
      biggest.adjustment = residue / 100;
      adjustedUnitId = biggest.unitId;
    }

    const total = round2(lines.reduce((acc, l) => acc + cents(l.amount), 0) / 100);
    return {
      expense: round2(expense),
      lines,
      total,
      difference: round2(total - round2(expense)),
      residue: residue / 100,
      adjustedUnitId,
      closed: cents(total) === target,
    };
  },
  /** Despesa rateável de uma competência: tudo que foi lançado como despesa. */
  rateableExpense(entries, competence) {
    return round2(
      entries.filter((e) => e.competence === competence && e.kind === 'despesa').reduce((s, e) => s + e.amount, 0)
    );
  },

  // ---- Cotas: situação e juros — sempre derivados ----
  /**
   * `vencida` não existe nos dados: sai daqui. `acordo` é decisão registrada
   * e por isso continua valendo mesmo depois do vencimento.
   */
  dueStatus(due, now = NOW) {
    if (due.paidAt) return 'paga';
    if (due.status === 'acordo') return 'acordo';
    return new Date(due.dueAt).getTime() < now.getTime() ? 'vencida' : 'aberta';
  },
  isOverdue(due, now = NOW) {
    return CDQ.dueStatus(due, now) === 'vencida';
  },
  /** Dias inteiros de atraso; 0 quando não está vencida. */
  daysLate(due, now = NOW) {
    if (!CDQ.isOverdue(due, now)) return 0;
    const diff = now.getTime() - new Date(due.dueAt).getTime();
    return Math.max(0, Math.floor(diff / DAY_MS));
  },
  /**
   * Multa fixa sobre o principal mais juros de mora pro rata die. Nunca lê
   * `due.interest`: aquele campo guarda o que já foi cobrado na baixa.
   */
  computeInterest(due, settings, now = NOW) {
    const principal = round2(due.total);
    const days = CDQ.daysLate(due, now);
    const dailyPercent = settings.monthlyInterestPercent / 30;

    if (days === 0) {
      return {
        days: 0,
        principal,
        fine: 0,
        interest: 0,
        total: principal,
        dailyPercent,
        lines: [
          { key: 'principal', amount: principal },
          { key: 'total', amount: principal, check: true },
        ],
      };
    }

    const fine = round2((principal * settings.finePercent) / 100);
    const interest = round2((principal * dailyPercent * days) / 100);
    const total = round2(principal + fine + interest);

    return {
      days,
      principal,
      fine,
      interest,
      total,
      dailyPercent,
      lines: [
        { key: 'principal', amount: principal },
        { key: 'fine', params: { percent: settings.finePercent }, amount: fine },
        { key: 'interest', params: { count: days, monthly: settings.monthlyInterestPercent, daily: dailyPercent }, amount: interest },
        { key: 'total', amount: total, check: true },
      ],
    };
  },
  duesOfCompetence(dues, competence) {
    return dues.filter((d) => d.competence === competence);
  },
  duesOfUnit(dues, unitId) {
    return dues.filter((d) => d.unitId === unitId).sort((a, b) => b.competence.localeCompare(a.competence));
  },
  /**
   * Inadimplência = valor vencido / valor emitido. Serve para a competência
   * inteira (sem `unitId`) e para uma unidade (sem `competence`).
   */
  delinquency(dues, filter = {}, now = NOW) {
    const empty = { issued: 0, paid: 0, open: 0, overdue: 0, agreement: 0, rate: 0, overdueCount: 0, count: 0 };
    const rows = dues.filter(
      (d) =>
        (filter.competence === undefined || d.competence === filter.competence) &&
        (filter.unitId === undefined || d.unitId === filter.unitId)
    );
    if (rows.length === 0) return { ...empty };

    const acc = { ...empty, count: rows.length };
    for (const d of rows) {
      acc.issued += d.total;
      const st = CDQ.dueStatus(d, now);
      if (st === 'paga') acc.paid += d.total;
      else if (st === 'vencida') {
        acc.overdue += d.total;
        acc.overdueCount++;
      } else if (st === 'acordo') acc.agreement += d.total;
      else acc.open += d.total;
    }
    acc.issued = round2(acc.issued);
    acc.paid = round2(acc.paid);
    acc.open = round2(acc.open);
    acc.overdue = round2(acc.overdue);
    acc.agreement = round2(acc.agreement);
    acc.rate = acc.issued > 0 ? round2((acc.overdue / acc.issued) * 100) : 0;
    return acc;
  },
  /** Unidade inadimplente = tem pelo menos uma cota vencida. */
  isUnitDelinquent(dues, unitId, now = NOW) {
    return dues.some((d) => d.unitId === unitId && CDQ.isOverdue(d, now));
  },
  delinquentUnitIds(dues, now = NOW) {
    const set = new Set();
    for (const d of dues) if (CDQ.isOverdue(d, now)) set.add(d.unitId);
    return set;
  },
  /** Cotas em aberto que vencem nos próximos `days` dias. */
  dueSoon(dues, days = 15, now = NOW) {
    const limit = now.getTime() + days * DAY_MS;
    return dues
      .filter((d) => CDQ.dueStatus(d, now) === 'aberta' && new Date(d.dueAt).getTime() <= limit)
      .sort((a, b) => a.dueAt.localeCompare(b.dueAt));
  },
  overdueDues(dues, now = NOW) {
    return dues.filter((d) => CDQ.isOverdue(d, now)).sort((a, b) => a.dueAt.localeCompare(b.dueAt));
  },

  // ---- Reservas de área comum ----
  /** Reservas que ocupam a agenda (recusada e cancelada não bloqueiam). */
  blockingBookings(bookings) {
    return bookings.filter((b) => b.status === 'solicitada' || b.status === 'aprovada');
  },
  bookingsOfDate(bookings, date) {
    return bookings.filter((b) => b.date === date).sort((a, b) => a.startHour - b.startHour);
  },
  bookingsOfUnit(bookings, unitId) {
    return bookings.filter((b) => b.unitId === unitId).sort((a, b) => b.date.localeCompare(a.date));
  },
  /** Reservas que contam para o teto mensal da unidade naquela área. */
  bookingsInMonth(bookings, unitId, areaId, date, ignoreId) {
    const month = date.slice(0, 7);
    return CDQ.blockingBookings(bookings).filter(
      (b) => b.unitId === unitId && b.areaId === areaId && b.date.slice(0, 7) === month && b.id !== ignoreId
    );
  },
  /**
   * A regra da reserva, na ordem em que a portaria confere: faixa válida,
   * horário de funcionamento, duração mínima, data no passado, conflito com
   * outra reserva da mesma área e, por fim, o teto por unidade no mês.
   */
  checkBooking(draft, area, bookings, units, now = NOW) {
    if (!area) return { ok: false, issue: 'noArea' };
    if (!draft.date) return { ok: false, issue: 'noDate' };
    if (draft.endHour <= draft.startHour) return { ok: false, issue: 'range' };

    if (draft.startHour < area.openHour || draft.endHour > area.closeHour) {
      return { ok: false, issue: 'closed', params: { open: area.openHour, close: area.closeHour } };
    }

    const hours = draft.endHour - draft.startHour;
    if (hours < area.minHours) {
      return { ok: false, issue: 'minHours', params: { count: area.minHours, hours } };
    }

    if (parseDate(draft.date).getTime() < startOfDay(now).getTime()) {
      return { ok: false, issue: 'past' };
    }

    const conflict = CDQ.blockingBookings(bookings).find(
      (b) =>
        b.areaId === draft.areaId &&
        b.date === draft.date &&
        b.id !== draft.id &&
        draft.startHour < b.endHour &&
        draft.endHour > b.startHour
    );
    if (conflict) {
      const other = CDQ.unitById(units, conflict.unitId);
      return {
        ok: false,
        issue: 'overlap',
        conflict,
        params: { code: other?.code ?? '—', id: conflict.id, start: conflict.startHour, end: conflict.endHour },
      };
    }

    const inMonth = CDQ.bookingsInMonth(bookings, draft.unitId, draft.areaId, draft.date, draft.id);
    if (inMonth.length >= area.maxPerMonth) {
      return { ok: false, issue: 'maxPerMonth', params: { count: area.maxPerMonth, used: inMonth.length } };
    }

    return { ok: true };
  },
  /** Reservas dos próximos `days` dias, já ordenadas. */
  upcomingBookings(bookings, days = 7, now = NOW) {
    const from = isoDate(startOfDay(now));
    const until = new Date(now.getTime() + days * DAY_MS);
    const to = isoDate(until);
    return CDQ.blockingBookings(bookings)
      .filter((b) => b.date >= from && b.date <= to)
      .sort((a, b) => a.date.localeCompare(b.date) || a.startHour - b.startHour);
  },
  /** Grade do mês: uma entrada por dia, com as reservas daquele dia. */
  bookingCalendar(bookings, competence, areaId, now = NOW) {
    const [y, m] = competence.split('-').map(Number);
    const first = new Date(y, m - 1, 1);
    const start = new Date(first);
    start.setDate(1 - first.getDay());
    const today = isoDate(startOfDay(now));

    const pool = areaId === 'todas' ? bookings : bookings.filter((b) => b.areaId === areaId);
    const cells = [];
    for (let i = 0; i < 42; i++) {
      const d = new Date(start);
      d.setDate(start.getDate() + i);
      const date = isoDate(d);
      cells.push({
        date,
        day: d.getDate(),
        inMonth: d.getMonth() === m - 1,
        isToday: date === today,
        isPast: date < today,
        bookings: pool.filter((b) => b.date === date).sort((a, b) => a.startHour - b.startHour),
      });
    }
    return cells;
  },

  // ---- Assembleias: voto com peso da fração, quórum e ata ----
  /** Em votação = já passou da convocação e ainda não tem ata lavrada. */
  assemblyPhase(a, now = NOW) {
    if (a.minutes) return 'encerrada';
    return new Date(a.happensAt).getTime() <= now.getTime() ? 'em-votacao' : 'convocada';
  },
  /**
   * Uma unidade vota uma vez por item. Unidade inadimplente não vota — a
   * tela mostra o motivo e o valor vencido que trava o voto.
   */
  voteEligibility(unit, assembly, itemId, dues, now = NOW) {
    if (CDQ.assemblyPhase(assembly, now) !== 'em-votacao') return { allowed: false, reason: 'closed' };
    if (!unit.active) return { allowed: false, reason: 'inactive' };

    const overdue = CDQ.delinquency(dues, { unitId: unit.id }, now).overdue;
    if (overdue > 0) return { allowed: false, reason: 'delinquent', overdue };

    const voted = assembly.votes.some((v) => v.itemId === itemId && v.unitId === unit.id);
    if (voted) return { allowed: false, reason: 'already' };

    return { allowed: true };
  },
  /**
   * Apuração ponderada pela fração ideal. Voto de unidade que ficou
   * inadimplente é descartado e contabilizado à parte.
   */
  tallyItem(assembly, itemId, units, dues, now = NOW) {
    const item = assembly.agenda.find((i) => i.id === itemId);
    const blocked = CDQ.delinquentUnitIds(dues, now);
    const options = (item?.options ?? []).map((option) => ({ option, weight: 0, share: 0, count: 0 }));

    let totalPpm = 0;
    let votedUnits = 0;
    let discarded = 0;

    for (const vote of assembly.votes) {
      if (vote.itemId !== itemId) continue;
      const unit = CDQ.unitById(units, vote.unitId);
      if (!unit || !unit.active) {
        discarded++;
        continue;
      }
      if (blocked.has(unit.id)) {
        discarded++;
        continue;
      }
      const row = options.find((o) => o.option === vote.option);
      if (!row) {
        discarded++;
        continue;
      }
      row.weight += CDQ.fractionPpm(unit.fraction);
      row.count++;
      totalPpm += CDQ.fractionPpm(unit.fraction);
      votedUnits++;
    }

    for (const o of options) {
      const ppm = o.weight;
      o.weight = round2(ppm / 10_000);
      o.share = totalPpm > 0 ? round2((ppm / totalPpm) * 100) : 0;
    }

    const leader = options.reduce(
      (best, o) => (o.count > 0 && (!best || o.weight > best.weight) ? o : best),
      null
    );

    return { itemId, options, totalWeight: round2(totalPpm / 10_000), votedUnits, discarded, leader };
  },
  /**
   * Quórum = soma das frações das unidades que votaram (uma vez, em qualquer
   * item) contra `quorumPercent`. A ata só sai com quórum atingido.
   */
  assemblyQuorum(assembly, units, dues, now = NOW) {
    const blocked = CDQ.delinquentUnitIds(dues, now);
    const present = new Set();
    for (const v of assembly.votes) {
      const unit = CDQ.unitById(units, v.unitId);
      if (!unit || !unit.active || blocked.has(unit.id)) continue;
      present.add(unit.id);
    }
    let ppm = 0;
    for (const id of present) {
      const unit = CDQ.unitById(units, id);
      if (unit) ppm += CDQ.fractionPpm(unit.fraction);
    }
    const percent = round2(ppm / 10_000);
    const reached = percent >= assembly.quorumPercent;
    return {
      percent,
      requiredPercent: assembly.quorumPercent,
      reached,
      votedUnits: present.size,
      totalUnits: units.filter((u) => u.active).length,
      missingPercent: reached ? 0 : round2(assembly.quorumPercent - percent),
    };
  },
  canIssueMinutes(assembly, units, dues, now = NOW) {
    if (assembly.minutes) return false;
    return CDQ.assemblyQuorum(assembly, units, dues, now).reached;
  },

  // ---- Ocorrências: prazo pela prioridade ----
  ticketDueAt(openedAt, priority) {
    const d = new Date(openedAt);
    d.setDate(d.getDate() + SLA_DAYS[priority]);
    return d.toISOString();
  },
  isTicketOpen(t) {
    return t.status === 'aberta' || t.status === 'em-andamento';
  },
  /** Dias de atraso da ocorrência — derivados, nunca gravados. */
  ticketLateDays(t, now = NOW) {
    if (!CDQ.isTicketOpen(t)) return 0;
    const diff = now.getTime() - new Date(t.dueAt).getTime();
    return diff <= 0 ? 0 : Math.max(1, Math.floor(diff / DAY_MS));
  },
  isTicketLate(t, now = NOW) {
    return CDQ.ticketLateDays(t, now) > 0;
  },
  /** Horas que ainda restam do prazo (negativo quando estourou). */
  ticketHoursLeft(t, now = NOW) {
    return Math.round((new Date(t.dueAt).getTime() - now.getTime()) / 3_600_000);
  },
  openTickets(list) {
    return list.filter(CDQ.isTicketOpen);
  },
  ticketsOfUnit(list, unitId) {
    return list.filter((t) => t.unitId === unitId).sort((a, b) => b.openedAt.localeCompare(a.openedAt));
  },

  // ---- Prestação de contas ----
  ledgerRows(entries, competence, kind) {
    const map = new Map();
    for (const e of entries) {
      if (e.competence !== competence || e.kind !== kind) continue;
      const row = map.get(e.category) ?? { category: e.category, label: e.label, amount: 0, planned: 0, variance: 0, variancePercent: 0, count: 0 };
      row.amount += e.amount;
      row.planned += e.planned;
      row.count++;
      map.set(e.category, row);
    }
    return [...map.values()]
      .map((r) => {
        const amount = round2(r.amount);
        const planned = round2(r.planned);
        const variance = round2(amount - planned);
        return { ...r, amount, planned, variance, variancePercent: planned > 0 ? round2((variance / planned) * 100) : 0 };
      })
      .sort((a, b) => b.amount - a.amount);
  },
  ledgerSummary(entries, competence) {
    let revenue = 0;
    let expense = 0;
    let plannedRevenue = 0;
    let plannedExpense = 0;
    for (const e of entries) {
      if (e.competence !== competence) continue;
      if (e.kind === 'receita') {
        revenue += e.amount;
        plannedRevenue += e.planned;
      } else {
        expense += e.amount;
        plannedExpense += e.planned;
      }
    }
    revenue = round2(revenue);
    expense = round2(expense);
    plannedRevenue = round2(plannedRevenue);
    plannedExpense = round2(plannedExpense);
    const balance = round2(revenue - expense);
    const plannedBalance = round2(plannedRevenue - plannedExpense);
    return { revenue, expense, balance, plannedRevenue, plannedExpense, plannedBalance, variance: round2(balance - plannedBalance) };
  },
  /** Série receita x despesa das competências informadas (mais antiga primeiro). */
  revenueExpenseSeries(entries, competences) {
    const labels = [];
    const revenue = [];
    const expense = [];
    const balance = [];
    for (const c of [...competences].sort()) {
      const s = CDQ.ledgerSummary(entries, c);
      labels.push(c);
      revenue.push(s.revenue);
      expense.push(s.expense);
      balance.push(s.balance);
    }
    return { labels, revenue, expense, balance };
  },

  // ---- Avisos ----
  recentNotices(list, limit = 6) {
    return [...list].sort((a, b) => b.at.localeCompare(a.at)).slice(0, limit);
  },
  noticesByCategory(list, category) {
    const rows = category === 'todas' ? list : list.filter((n) => n.category === category);
    return [...rows].sort((a, b) => b.at.localeCompare(a.at));
  },
};
window.CDQ = CDQ;

/** Formatadores expostos para as fábricas de página (fora do escopo do Alpine). */
window.cdFormat = {
  currency: (v) => formatCurrency(v ?? 0, i18n.lang),
  compact: (v) => formatCompact(v ?? 0, i18n.lang),
  number: (v) => formatNumber(v ?? 0, i18n.lang),
  date: (iso) => (iso ? formatDate(iso, i18n.lang) : '—'),
  datetime: (iso) => (iso ? formatDateTime(iso, i18n.lang) : '—'),
  time: (iso) => (iso ? formatTime(iso, i18n.lang) : '—'),
  duration: formatDuration,
  competenceMonth: (c) => competenceMonth(c, i18n.lang),
  fractionPercent,
};

// ─── Magics de i18n e formatação ────────────────────────────────────────────
// Cada magic toca o `ui.lang` reativo para que x-text/x-bind rodem de novo
// quando o idioma muda.
const touchLang = () => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
};

Alpine.magic('t', () => (key, params) => {
  touchLang();
  return i18n.t(key, params);
});
Alpine.magic('tArray', () => (key) => {
  touchLang();
  return i18n.tArray(key);
});
Alpine.magic('lang', () => {
  touchLang();
  return i18n.lang;
});
Alpine.magic('currency', () => (value) => {
  touchLang();
  return formatCurrency(value ?? 0, i18n.lang);
});
Alpine.magic('compact', () => (value) => {
  touchLang();
  return formatCompact(value ?? 0, i18n.lang);
});
Alpine.magic('number', () => (value) => {
  touchLang();
  return formatNumber(value ?? 0, i18n.lang);
});
Alpine.magic('date', () => (iso) => {
  touchLang();
  return iso ? formatDate(iso, i18n.lang) : '—';
});
Alpine.magic('datetime', () => (iso) => {
  touchLang();
  return iso ? formatDateTime(iso, i18n.lang) : '—';
});
Alpine.magic('time', () => (iso) => {
  touchLang();
  return iso ? formatTime(iso, i18n.lang) : '—';
});
Alpine.magic('competenceMonth', () => (c) => {
  touchLang();
  return competenceMonth(c, i18n.lang);
});
Alpine.magic('fractionPercent', () => (fraction, digits) => fractionPercent(fraction, digits));
/** Consultas derivadas de forma reativa ao idioma (rótulos traduzidos). */
Alpine.magic('q', () => CDQ);

// ─── UI store — chave: cd-ui ────────────────────────────────────────────────
let toastId = 0;
const savedUi = load('cd-ui', {});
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
      this.sidebarCollapsed;
      this.cookiesAccepted;
      this.applyTheme();
      save('cd-ui', { darkMode: this.darkMode, sidebarCollapsed: this.sidebarCollapsed, cookiesAccepted: this.cookiesAccepted });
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

// ─── Auth store — chave: cd-auth (demo sindico@portaria.com / demo123) ──────
Alpine.store('auth', {
  user: load('cd-auth', { user: null }).user ?? null,

  init() {
    // A sessão do Laravel é a fonte da verdade: entrou pelo /login, o store
    // acompanha; saiu, o store esvazia.
    this.user = CD.user ?? null;
    Alpine.effect(() => {
      this.user;
      save('cd-auth', { user: this.user });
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
  get initials() {
    if (!this.user) return '?';
    return this.user.name
      .split(' ')
      .slice(0, 2)
      .map((w) => (w[0] || '').toUpperCase())
      .join('');
  },
});

// ─── Filtros — chave: cd-filters ────────────────────────────────────────────
// Competência (cotas, prestação de contas, calendário) e bloco (unidades,
// cotas, ocorrências) atravessam a navegação sem virar parâmetro de rota.
const savedFilters = load('cd-filters', {});
const competencesNow = CD.competences || [];
Alpine.store('filters', {
  // A competência gravada pode ser de um mês que já saiu da janela de três
  // meses; nesse caso volta para a última fechada, igual ao merge do zustand.
  competence:
    savedFilters.competence && competencesNow.includes(savedFilters.competence)
      ? savedFilters.competence
      : CD.closedCompetence,
  block: savedFilters.block ?? 'todos',
  areaId: savedFilters.areaId ?? 'todas',

  init() {
    Alpine.effect(() => {
      this.competence;
      this.block;
      this.areaId;
      save('cd-filters', { competence: this.competence, block: this.block, areaId: this.areaId }, 1);
    });
  },
  setCompetence(v) {
    this.competence = v;
  },
  setBlock(v) {
    this.block = v;
  },
  setAreaId(v) {
    this.areaId = v;
  },
  reset() {
    this.competence = CD.closedCompetence;
    this.block = 'todos';
    this.areaId = 'todas';
  },
});

// ─── Condo store — chave: cd-data ───────────────────────────────────────────
// Espelha condominium/react src/stores/condo.ts: unidades, pessoas, cotas,
// áreas, reservas, assembleias, ocorrências e lançamentos, com as mesmas
// ações e as mesmas recusas (reserva em conflito, voto de inadimplente, ata
// sem quórum).
function seedCondo() {
  return {
    seedStamp: CD.currentCompetence,
    settings: clone(CD.condo || {}),
    units: clone(CD.units || []),
    people: clone(CD.people || []),
    dues: clone(CD.dues || []),
    areas: clone(CD.areas || []),
    bookings: clone(CD.bookings || []),
    assemblies: clone(CD.assemblies || []),
    tickets: clone(CD.tickets || []),
    entries: clone(CD.entries || []),
    notices: clone(CD.notices || []),
    documents: clone(CD.documents || []),
  };
}

const savedCondo = load('cd-data', null);
// Se o mês virou desde a última visita, o estado gravado descreve outra
// competência corrente — melhor semear de novo do que mostrar um calendário
// que não existe mais.
const initialCondo = savedCondo && savedCondo.seedStamp === CD.currentCompetence ? savedCondo : seedCondo();

Alpine.store('condo', {
  ...initialCondo,

  init() {
    Alpine.effect(() => {
      this.units.length;
      this.people.length;
      this.dues.length;
      this.areas.length;
      this.bookings.length;
      this.assemblies.length;
      this.tickets.length;
      this.entries.length;
      this.notices.length;
      this.documents.length;
      JSON.stringify(this.settings);
      save(
        'cd-data',
        {
          seedStamp: this.seedStamp,
          settings: this.settings,
          units: this.units,
          people: this.people,
          dues: this.dues,
          areas: this.areas,
          bookings: this.bookings,
          assemblies: this.assemblies,
          tickets: this.tickets,
          entries: this.entries,
          notices: this.notices,
          documents: this.documents,
        },
        1
      );
    });
  },

  /** Tudo que as consultas derivadas precisam, num objeto só. */
  get data() {
    return {
      units: this.units,
      people: this.people,
      dues: this.dues,
      areas: this.areas,
      bookings: this.bookings,
      assemblies: this.assemblies,
      tickets: this.tickets,
      entries: this.entries,
      notices: this.notices,
      documents: this.documents,
    };
  },

  // ---- Unidades ----
  unit(id) {
    return CDQ.unitById(this.units, id);
  },
  updateUnit(id, patch) {
    this.units = this.units.map((u) => (u.id === id ? { ...u, ...patch } : u));
  },

  // ---- Cotas ----
  /** Gera a cota da competência rateando a despesa pela fração ideal. */
  generateDues(competence) {
    const expense = CDQ.rateableExpense(this.entries, competence);
    const existing = this.dues.filter((d) => d.competence === competence);
    if (existing.length > 0) {
      const total = round2(existing.reduce((s, d) => s + d.total, 0));
      return { ok: false, created: 0, duplicated: true, expense, total };
    }

    const ap = CDQ.apportion(expense, this.units);
    const [y, m] = competence.split('-').map(Number);
    const dueAt = new Date(y, m - 1, this.settings.dueDay, 12).toISOString();

    let id = nextId(this.dues);
    const created = ap.lines.map((line) => {
      const ordinary = line.amount;
      const reserveFund = round2((ordinary * this.settings.reserveFundPercent) / 100);
      const total = round2(ordinary + reserveFund);
      return {
        id: id++,
        unitId: line.unitId,
        competence,
        ordinary,
        reserveFund,
        extras: [],
        total,
        dueAt,
        status: 'aberta',
        paidAt: null,
        interest: 0,
      };
    });

    this.dues = [...this.dues, ...created];
    return { ok: true, created: created.length, duplicated: false, expense, total: round2(created.reduce((s, d) => s + d.total, 0)) };
  },
  /** Baixa do pagamento: grava a data e os juros efetivamente cobrados. */
  payDue(dueId) {
    const due = this.dues.find((d) => d.id === dueId);
    if (!due || due.paidAt) return undefined;
    // Os juros só viram fato agora, na baixa. Até aqui eram cálculo.
    const charge = CDQ.computeInterest(due, this.settings, NOW);
    const paid = { ...due, paidAt: NOW.toISOString(), status: 'paga', interest: round2(charge.fine + charge.interest) };
    this.dues = this.dues.map((d) => (d.id === dueId ? paid : d));
    return paid;
  },
  /** Desfaz a baixa (erro de conciliação). */
  reopenDue(dueId) {
    this.dues = this.dues.map((d) => (d.id === dueId ? { ...d, paidAt: null, status: 'aberta', interest: 0 } : d));
  },
  /** Registra acordo — a cota deixa de contar como vencida. */
  setAgreement(dueId, on) {
    this.dues = this.dues.map((d) => (d.id === dueId && !d.paidAt ? { ...d, status: on ? 'acordo' : 'aberta' } : d));
  },

  // ---- Reservas ----
  /** Cria a reserva se a regra deixar; devolve o mesmo relatório da tela. */
  requestBooking(draft) {
    const area = CDQ.areaById(this.areas, draft.areaId);
    const check = CDQ.checkBooking(draft, area, this.bookings, this.units, NOW);
    if (!check.ok || !area) return check;

    const booking = {
      id: nextId(this.bookings),
      areaId: draft.areaId,
      unitId: draft.unitId,
      date: draft.date,
      startHour: draft.startHour,
      endHour: draft.endHour,
      status: 'solicitada',
      fee: area.feeAmount,
      note: draft.note ?? '',
    };
    this.bookings = [...this.bookings, booking];
    return { ...check, booking };
  },
  approveBooking(id) {
    const booking = this.bookings.find((b) => b.id === id);
    if (!booking) return { ok: false, issue: 'notFound' };
    const area = CDQ.areaById(this.areas, booking.areaId);
    // Reconferência: entre o pedido e a aprovação outra reserva pode ter
    // entrado na mesma faixa.
    const check = CDQ.checkBooking(
      { ...booking, id: booking.id },
      area,
      this.bookings.filter((b) => b.id !== id),
      this.units,
      NOW
    );
    if (!check.ok) return check;
    this.bookings = this.bookings.map((b) => (b.id === id ? { ...b, status: 'aprovada' } : b));
    return check;
  },
  rejectBooking(id) {
    this.bookings = this.bookings.map((b) => (b.id === id ? { ...b, status: 'recusada' } : b));
  },
  cancelBooking(id) {
    this.bookings = this.bookings.map((b) => (b.id === id ? { ...b, status: 'cancelada' } : b));
  },

  // ---- Assembleias ----
  castVote(assemblyId, itemId, unitId, option) {
    const assembly = this.assemblies.find((a) => a.id === assemblyId);
    const unit = CDQ.unitById(this.units, unitId);
    if (!assembly || !unit) return { ok: false, eligibility: { allowed: false, reason: 'inactive' } };
    const eligibility = CDQ.voteEligibility(unit, assembly, itemId, this.dues, NOW);
    if (!eligibility.allowed) return { ok: false, eligibility };

    const updated = { ...assembly, votes: [...assembly.votes, { itemId, unitId, option, at: NOW.toISOString() }] };
    this.assemblies = this.assemblies.map((a) => (a.id === assemblyId ? updated : a));
    return { ok: true, eligibility };
  },
  /** Lavra a ata; só sai com o quórum atingido. */
  issueMinutes(assemblyId, text) {
    const assembly = this.assemblies.find((a) => a.id === assemblyId);
    if (!assembly || assembly.minutes) return false;
    if (!CDQ.assemblyQuorum(assembly, this.units, this.dues, NOW).reached) return false;
    this.assemblies = this.assemblies.map((a) => (a.id === assemblyId ? { ...a, minutes: text } : a));
    return true;
  },

  // ---- Ocorrências ----
  openTicket(input) {
    const openedAt = NOW.toISOString();
    const unit = CDQ.unitById(this.units, input.unitId);
    const ticket = {
      id: nextId(this.tickets),
      unitId: input.unitId,
      openedById: unit?.residentIds[0] ?? 1,
      kind: input.kind,
      title: input.title,
      description: input.description,
      priority: input.priority,
      status: 'aberta',
      openedAt,
      // O prazo nasce da prioridade, nunca é digitado.
      dueAt: CDQ.ticketDueAt(openedAt, input.priority),
      ownerId: input.ownerId,
      log: [{ at: openedAt, byId: unit?.residentIds[0] ?? 1, text: '#received' }],
    };
    this.tickets = [ticket, ...this.tickets];
    return ticket;
  },
  moveTicket(id, status, byId = 1) {
    const token =
      status === 'em-andamento' ? '#assigned' : status === 'resolvida' ? '#closed' : status === 'cancelada' ? '#cancelled' : '#received';
    this.tickets = this.tickets.map((t) =>
      t.id === id ? { ...t, status, log: [...t.log, { at: NOW.toISOString(), byId, text: token }] } : t
    );
  },
  assignTicket(id, ownerId) {
    this.tickets = this.tickets.map((t) =>
      t.id === id ? { ...t, ownerId, log: [...t.log, { at: NOW.toISOString(), byId: ownerId, text: '#assigned' }] } : t
    );
  },
  addTicketNote(id, byId, text) {
    this.tickets = this.tickets.map((t) => (t.id === id ? { ...t, log: [...t.log, { at: NOW.toISOString(), byId, text }] } : t));
  },

  // ---- Lançamentos e configurações ----
  addEntry(entry) {
    const row = { ...entry, id: nextId(this.entries) };
    this.entries = [...this.entries, row];
    return row;
  },
  updateSettings(patch) {
    this.settings = { ...this.settings, ...patch };
  },
  resetDemo() {
    Object.assign(this, seedCondo());
  },
});

Alpine.start();
