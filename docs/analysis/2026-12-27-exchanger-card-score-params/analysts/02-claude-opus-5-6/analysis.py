import json
import re
import sys
from fractions import Fraction

NL = chr(10)
docs = json.load(sys.stdin)
if isinstance(docs.get('documents'), dict):
    docs = docs['documents']


def body(d):
    return d.get('text', '') if isinstance(d, dict) else str(d)


def show(name, value):
    print(name + ': ' + json.dumps(value, ensure_ascii=False, sort_keys=True))


main = ''
code = ''
for key in docs:
    t = body(docs[key])
    if NL + '[EXCHANGERS_74]' + NL in t:
        main = t
    if 'BFmkijY2.js (full' in t:
        code = t
if not main:
    print('ERROR: section EXCHANGERS_74 not found')
    sys.exit(0)

NAMES = ['VOCAB', 'EXCHANGERS_74', 'SCORE_CHANGES_71', 'CROSS_SNAPSHOT_DIFFS_80']
sec = {n: [] for n in NAMES}
cur = None
for ln in main.split(NL):
    ln = ln.rstrip(chr(13))
    if ln.startswith('[') and ln.endswith(']') and ln[1:-1] in NAMES:
        cur = ln[1:-1]
        continue
    if cur and ln.strip():
        sec[cur].append(ln)

vocab = {}
for ln in sec['VOCAB']:
    k, v = ln.split('=', 1)
    vocab[k] = v

width_errors = []


def table(name):
    lines = sec[name]
    head = lines[0].split('|')
    out = []
    for ln in lines[1:]:
        cells = [vocab.get(c, c) for c in ln.split('|')]
        if len(cells) != len(head):
            width_errors.append([name, cells[0], len(cells), len(head)])
            cells = (cells + [''] * len(head))[:len(head)]
        out.append(dict(zip(head, cells)))
    return out


rows = table('EXCHANGERS_74')
changes = table('SCORE_CHANGES_71')
diffs = table('CROSS_SNAPSHOT_DIFFS_80')
latest = {r['slug']: r for r in rows}
show('parsed', {'exchangers': len(rows), 'score_changes': len(changes), 'diff_rows': len(diffs), 'vocab': len(vocab), 'width_errors': width_errors})

# --- restore 9 snapshots ---
snaps = [{s: dict(r) for s, r in latest.items()} for _ in range(9)]
diff_bad = []
field_changes = 0
for d in diffs:
    i = int(d['snap'])
    slug = d['slug']
    for ch in d['changes_vs_latest'].split('; '):
        f, v = ch.split('=', 1)
        old, new = v.split('->', 1)
        field_changes += 1
        if latest[slug].get(f, '') != new:
            diff_bad.append([i, slug, f, new, latest[slug].get(f)])
        snaps[i][slug][f] = old
show('diffs', {'field_changes': field_changes, 'inconsistent_with_latest': diff_bad[:10]})

# --- formula ---
W_OUT = {'manual_review': 4, 'freeze': -14, '': 0}
W_REC = {'described': 8, 'unclear': 0, 'denied': 0, '': 0}
W_KYC = {'optional': 2, 'depends_on_amount': 2, 'required': -2, '': 0}
W_SC = {'A': 1, 'B': 2, 'C': 3, 'E': 4, 'F': 3}
W_DIS = {0: 0, 1: -6, 2: -10}


def inputs(r, src):
    if src == 'p':
        return (r['p.ri.aml_outcome'], r['p.ri.aml_recover_path'], r['p.ki.mode'], r['p.ki.refund_aml_no_kyc'], r['p.open_disputes'])
    return (r['c.aml_outcome'], r['c.aml_recover_path'], r['c.kyc_mode'], r['c.kyc_refund_aml_no_kyc'], r['c.open_disputes_count'])


def score(r, src):
    out, rec, kyc, nk, dis = inputs(r, src)
    dis = int(dis or 0)
    if out not in W_OUT or rec not in W_REC or kyc not in W_KYC or dis not in W_DIS:
        return None
    if r['p.sc.D'] == 'firm':
        return None
    total = 50 + W_OUT[out] + W_REC[rec] + W_KYC[kyc] + (4 if nk == '1' else 0) + W_DIS[dis]
    for s in W_SC:
        if r['p.sc.' + s] == 'firm':
            total += W_SC[s]
    return total


for src in ('p', 'c'):
    ok = 0
    n = 0
    bad = []
    for i, sn in enumerate(snaps):
        for slug, r in sn.items():
            n += 1
            exp = score(r, src)
            if exp is not None and str(exp) == r[src + '.trust_score']:
                ok += 1
            else:
                bad.append([i, slug, exp, r[src + '.trust_score']])
    show('formula_' + src, {'match': ok, 'total': n, 'mismatches': bad[:10]})

# --- independent weight identification (exact normal equations) ---
FEAT = ['ref_64', 'freeze', 'unclear', 'denied', 'required', 'depends', 'aml_no_kyc', 'A', 'B', 'C', 'E', 'F', 'disp1', 'disp2']


def feats(r):
    out, rec, kyc, nk, dis = inputs(r, 'p')
    v = [1, out == 'freeze', rec == 'unclear', rec == 'denied', kyc == 'required', kyc == 'depends_on_amount', nk == '1']
    v += [r['p.sc.' + s] == 'firm' for s in 'ABCEF']
    v += [dis == '1', dis == '2']
    return [int(x) for x in v]


seen = {}
for sn in snaps:
    for r in sn.values():
        seen[(tuple(feats(r)), int(r['p.trust_score']))] = 1
m = len(FEAT)
M = [[Fraction(0)] * (m + 1) for _ in range(m)]
for (x, y) in seen:
    for a in range(m):
        if x[a]:
            for b in range(m):
                M[a][b] += x[a] * x[b]
            M[a][m] += x[a] * y
rank = 0
for c in range(m):
    piv = next((q for q in range(rank, m) if M[q][c] != 0), None)
    if piv is None:
        continue
    M[rank], M[piv] = M[piv], M[rank]
    pv = M[rank][c]
    M[rank] = [z / pv for z in M[rank]]
    for q in range(m):
        if q != rank and M[q][c] != 0:
            k = M[q][c]
            M[q] = [z - k * w for z, w in zip(M[q], M[rank])]
    rank += 1
show('weights_from_snapshots_only', {'distinct_rows': len(seen), 'rank': rank, 'unknowns': m, 'solution': {FEAT[a]: str(M[a][m]) for a in range(m)} if rank == m else 'not identifiable'})

# --- score_changes ---
SC_NAME = {'неверная сумма или сеть': 1, 'задержка платежа': 2, 'сбой обменника': 3, 'после AML-проверки': 4, 'отмена до обработки': 3}
TRANS = {
    'Исход AML': {'не описан': 0, 'решает сервис': 4, 'заморозка': -14},
    'Выход из AML-проверки': {'не описан': 0, 'описан': 8},
    'KYC': {'не описан': 0, 'по риску или сумме': 2, 'обязателен всем': -2},
    'Возврат по AML без KYC': {'не описано': 0, 'нет': 0, 'да': 4},
}
PTS = re.compile(r'\(([+−-])(\d+)\)$')


def seg(s):
    mt = PTS.search(s)
    stated = 0
    if mt:
        stated = int(mt.group(2)) * (1 if mt.group(1) == '+' else -1)
        s = s[:mt.start()].strip()
    if s.startswith('Открыт спор'):
        return stated, [-6]
    if s.startswith('Спор на BestChange разрешён'):
        return stated, [6, 4]
    if s.startswith('Открыто споров на BestChange: 2'):
        return stated, [-10]
    if s.startswith('Возврат обещан твёрдо') or s.startswith('Возврат больше не обещан твёрдо'):
        val = sum(SC_NAME.get(x, 999) for x in re.findall('«([^»]+)»', s))
        return stated, [val if s.startswith('Возврат обещан') else -val]
    name, rest = s.split(': ', 1)
    a, b = rest.split(' → ')
    return stated, [TRANS[name][b] - TRANS[name][a]]


num = num_ok = null_old = no_cause = seg_n = seg_ok = 0
sc_bad = []
for r in changes:
    tot = 0
    if not r['cause']:
        no_cause += 1
    else:
        for s in r['cause'].split('; '):
            st, cand = seg(s)
            seg_n += 1
            seg_ok += st in cand
            if st not in cand:
                sc_bad.append([r['slug'], s, st, cand])
            tot += st
    if r['old'] == '':
        null_old += 1
    else:
        num += 1
        if int(r['new']) - int(r['old']) == tot:
            num_ok += 1
        else:
            sc_bad.append([r['slug'], r['old'], r['new'], tot])
show('score_changes', {'total': len(changes), 'numeric_pairs': num, 'numeric_pairs_match': num_ok, 'old_null': null_old, 'without_cause': no_cause, 'segments': seg_n, 'segments_match_weights': seg_ok, 'mismatches': sc_bad[:10], 'versions': sorted(set(r['ver'] for r in changes))})

by = {}
for r in changes:
    if r['snaps'] == 'all_9' or '8' in r['snaps'].split(','):
        by.setdefault(r['slug'], []).append(r)
breaks = []
end_ok = 0
for slug, rs in by.items():
    rest = sorted(rs, key=lambda z: z['date'])
    now = None
    while rest:
        d0 = rest[0]['date']
        same = [z for z in rest if z['date'] == d0]
        pick = next((z for z in same if z['old'] == now), same[0])
        if now is not None and pick['old'] != now:
            breaks.append([slug, d0, now, pick['old']])
        now = pick['new']
        rest.remove(pick)
    end_ok += now == latest[slug]['p.trust_score']
show('score_change_chains_latest', {'slugs': len(by), 'chain_breaks': breaks[:10], 'last_new_equals_current': end_ok})

# --- field influence ---
USED = {'p.trust_score', 'c.trust_score', 'p.trust_tier', 'p.ri.aml_outcome', 'c.aml_outcome', 'p.ri.aml_recover_path', 'c.aml_recover_path', 'p.ki.mode', 'c.kyc_mode', 'p.ki.refund_aml_no_kyc', 'c.kyc_refund_aml_no_kyc', 'p.open_disputes', 'c.open_disputes_count'}
const = {}
varying = {}
for f in rows[0]:
    if f[:2] not in ('p.', 'c.', 's.') or f in USED or f.startswith('p.sc.'):
        continue
    vals = set(sn[s][f] for sn in snaps for s in sn)
    if len(vals) == 1:
        const[f] = list(vals)[0]
    else:
        varying[f] = len(vals)
show('constant_fields_inseparable_from_base', const)
show('varying_fields_outside_formula_distinct_values', varying)

# --- UI checks on latest snapshot ---
res = {}
mis = {}


def chk(name, slug, got, exp):
    a = res.setdefault(name, [0, 0])
    a[1] += 1
    if got == exp:
        a[0] += 1
    else:
        mis.setdefault(name, []).append([slug, got, exp])


def yes(r, f):
    return 1 if r[f] == '1' or r[f].startswith('True') else 0


UNITS = {'hours': ['час', 'часа', 'часов'], 'days': ['день', 'дня', 'дней'], 'business_days': ['рабочий день', 'рабочих дня', 'рабочих дней'], 'months': ['месяц', 'месяца', 'месяцев']}


def plural(n):
    if 11 <= n % 100 <= 14:
        return 2
    if n % 10 == 1:
        return 0
    return 1 if 2 <= n % 10 <= 4 else 2


def term(t):
    mx = t['max']
    mn = t.get('min')
    rng = str(mx) if mn is None or mn == mx else str(mn) + chr(8211) + str(mx)
    return ' за ' + rng + ' ' + UNITS[t['unit']][plural(mx)]


CHIP = {'no_refund': ('могут не вернуть', 'S3'), 'refund_no_docs': ('вернут без документов', 'S4'), 'refund_after_docs': ('вернут после документов', 'S1'), 'service_decides': ('решает сервис', 'S1'), 'not_described': ('порядок возврата не описан', 'S1')}
VERD = {'high': 'Высокий уровень доверия', 'moderate': 'Умеренный уровень доверия', 'risk': 'Низкий уровень доверия'}
AML_SIG = ['s.aml.aml_outcome_freeze', 's.aml.aml_outcome_manual_review', 's.aml.aml_outcome_refund', 's.aml.aml_outcome_unclear', 's.kyc.kyc_not_required', 's.kyc.kyc_outcome_described']
REV_SIG = ['s.reviews.min_reviews_100', 's.reviews.no_negative_7d', 's.reviews_disputes.no_disputes', 's.reviews_disputes.no_negative_30d']
Q_SIG = ['s.quality.no_delay_complaints', 's.quality.no_support_silence']
SIG = [f for f in rows[0] if f.startswith('s.')]
mismatch_e = []
review_gap = []
review_equal = []
fallback = []
row_refund = 0
for slug, r in latest.items():
    ts = int(r['p.trust_score'])
    tier = 'high' if ts >= 70 else 'moderate' if ts >= 35 else 'risk'
    chk('trust_tier', slug, r['p.trust_tier'], tier)
    chk('dom_header_score', slug, r['dom.ht'], str(ts))
    chk('dom_header_color', slug, r['dom.hs'], 'S2' if ts >= 70 else 'S0')
    chk('dom_verdict', slug, r['dom.vd'], VERD[tier])
    chk('dom_cta_same_as_header', slug, r['dom.ct'], '')
    st = {s: r['p.sc.' + s] for s in 'ABCDEF'}
    firm = sum(v == 'firm' for v in st.values())
    chk('coverage_is_firm_count', slug, r['p.ri.coverage_score'], str(firm))
    got = r['dom.cnt'].split(',')
    rev = sum(yes(r, f) for f in REV_SIG)
    chk('cnt_refund', slug, got[0], str(firm) + '/6')
    chk('cnt_kyc_aml', slug, got[1], str(sum(yes(r, f) for f in AML_SIG)) + '/6')
    chk('cnt_reviews_plain_sum', slug, got[2], str(rev) + '/4')
    adj = rev - (yes(r, 's.reviews_disputes.no_disputes') if r['p.disputes_state'] == 'untracked' else 0)
    chk('cnt_reviews_untracked_rule', slug, got[2], str(adj) + '/4')
    chk('cnt_service', slug, got[3], str(sum(yes(r, f) for f in Q_SIG)) + '/2')
    # signals from canonical fields
    chk('sig_aml_outcome_refund', slug, yes(r, AML_SIG[2]), int(r['c.aml_recover_path'] == 'described'))
    chk('sig_kyc_not_required', slug, yes(r, AML_SIG[4]), int(r['c.kyc_mode'] != 'required' and r['c.kyc_required_always'] != '1'))
    chk('sig_kyc_outcome_described', slug, yes(r, AML_SIG[5]), int(r['c.kyc_freeze_on_refusal'] == '1'))
    chk('sig_min_reviews_100', slug, yes(r, REV_SIG[0]), int(int(r['c.total_reviews_count'] or 0) >= 100))
    # aml_check code and chip term
    if r['p.ac.aml_no_refund']:
        cd = 'no_refund'
    elif r['p.ac.aml_no_docs'] == 'refund':
        cd = 'refund_no_docs'
    elif r['p.ac.aml_with_docs'] == 'refund':
        cd = 'refund_after_docs'
    elif r['p.ac.aml_with_docs'] == 'service_decides':
        cd = 'service_decides'
    else:
        cd = 'not_described'
    chk('aml_check_code_rule', slug, r['p.ac.code'], cd)
    raw = r['p.ac.aml_no_docs_term'] if cd == 'refund_no_docs' else r['p.ac.aml_with_docs_term'] if cd == 'refund_after_docs' else ''
    chk('chip_term_rule', slug, r['p.ac.chip_term'], raw if raw and json.loads(raw).get('firm') is True else '')
    label, style = CHIP[r['p.ac.code']]
    suf = ''
    if r['p.ac.chip_term'] and r['p.ac.code'] in ('refund_no_docs', 'refund_after_docs'):
        ct = json.loads(r['p.ac.chip_term'])
        if ct.get('firm') is True:
            suf = term(ct)
    chk('dom_policy_chips', slug, r['dom.ch'], 'Возврат: ' + str(firm) + ' из 6 [S1]; Проверка KYC и AML: ' + label + suf + ' [' + style + ']')
    # disputes, availability, cities
    od = int(r['p.open_disputes'] or 0)
    if r['p.disputes_state'] == 'untracked':
        dl, dw = 'Споры: не отслеживаются', '[]'
    elif od > 0:
        dl, dw = str(od) + ' ' + ['спор', 'спора', 'споров'][plural(od)], '[--warning]'
    else:
        dl, dw = 'Нет споров', '[]'
    hm = r['dom.hm']
    chk('dom_meta_disputes', slug, hm.endswith(dl), True)
    chk('dom_meta_unavailable', slug, hm.startswith('Временно недоступен'), r['p.available'] == '0')
    exp = []
    if r['p.available'] == '0':
        exp.append('Временно недоступен [--unavailable]')
    if r['p.has_license'] == '1':
        exp.append('Есть лицензия []')
    exp.append(dl + ' ' + dw)
    items = r['cat.chips'].split('; ')
    city = [z for z in items if z not in exp]
    chk('catalog_chips_except_city', slug, [z for z in items if z in exp] == exp and len(city) <= 1, True)
    mc = re.search(r'Доступно в (\d+)', hm)
    cc = None
    if city:
        mp = re.search(r'\+(\d+)', city[0])
        cc = 1 + (int(mp.group(1)) if mp else 0)
    chk('city_count_header_vs_catalog', slug, int(mc.group(1)) if mc else None, cc)
    # server labels
    if firm >= 3:
        rl = ('Возврат описан', 'positive')
    elif firm > 0:
        rl = ('Возврат описан частично', 'neutral')
    elif 'discretion' in st.values():
        rl = ('Возврат на усмотрение сервиса', 'neutral')
    else:
        rl = ('Возврат не описан', 'neutral')
    chk('label_refund', slug, [r['p.refund.label'], r['p.refund.tone']], list(rl))
    al = ['Могут заморозить средства', 'danger'] if r['p.ri.aml_outcome'] == 'freeze' else ['На усмотрение сервиса', 'neutral']
    chk('label_aml', slug, [r['p.aml.label'], r['p.aml.tone']], al)
    if r['p.ki.refund_standard_no_kyc'] == '0':
        kl = ['Возврат только после KYC', 'danger']
    elif r['p.ki.mode'] == 'required' or r['p.ki.required_always'] == '1':
        kl = ['KYC обязателен', 'warning']
    elif r['p.ki.freeze_on_refusal'] == '1':
        kl = ['Заморозка средств при отказе от KYC', 'warning']
    elif r['p.ki.mode'] == 'depends_on_amount':
        kl = ['KYC при крупных суммах', 'neutral']
    else:
        kl = ['KYC по риску', 'neutral']
    chk('label_kyc', slug, [r['p.kyc.label'], r['p.kyc.tone']], kl)
    cr = r['cat.rows']
    if cr:
        parts = cr.split('; ')
        chk('catalog_row_trust', slug, ' '.join(parts[0].split()), 'Trust Score ' + str(ts) + ' [--' + tier + ' --trust]')
        if len(parts) > 1:
            row_refund += 1
            pre = str(firm) + ' из 6 · ' if firm else ''
            chk('catalog_row_refund', slug, parts[1], 'Возврат ' + pre + rl[0] + ' []')
    # conflicts
    promised = 'refund' in (r['p.ac.aml_no_docs'], r['p.ac.aml_with_docs'])
    flag = 'refund_scenario_e_mismatch' in r['p.ac.review_reasons']
    chk('review_reason_equals_E_conflict', slug, flag, promised != (st['E'] == 'firm'))
    if flag:
        mismatch_e.append([slug, st['E'], r['p.ac.code']])
    mr = re.search(r'(\d+) отзыв', hm)
    shown = int(mr.group(1)) if mr else None
    tot = int(r['c.total_reviews_count'] or 0)
    if shown == tot:
        review_equal.append(slug)
    if shown is not None and shown >= 100 and not yes(r, REV_SIG[0]):
        review_gap.append([slug, shown, tot])
    t = sum(yes(r, f) for f in SIG)
    fallback.append([slug, ts, int(100.0 * t / len(SIG) + 0.5)])

show('ui_checks_match_total', res)
show('ui_mismatches', {k: v[:5] for k, v in mis.items()})

# --- distributions and conflicts ---


def dist(f):
    d = {}
    for r in rows:
        d[r[f] or 'null'] = d.get(r[f] or 'null', 0) + 1
    return d


for f in ('p.trust_tier', 'p.ri.aml_outcome', 'p.ri.aml_recover_path', 'p.ki.mode', 'p.ki.refund_aml_no_kyc', 'p.ac.code', 'p.available', 'p.open_disputes', 'p.disputes_state', 'p.sc.D', 'p.ri.fee_max_pct'):
    show('dist ' + f, dist(f))
show('E_vs_aml_check_conflicts', {'count': len(mismatch_e), 'items': mismatch_e})
show('chip_no_docs_without_bonus', [s for s, r in latest.items() if r['p.ac.code'] == 'refund_no_docs' and r['p.ki.refund_aml_no_kyc'] != '1'])
show('bonus_without_chip_no_docs', [s for s, r in latest.items() if r['p.ac.code'] != 'refund_no_docs' and r['p.ki.refund_aml_no_kyc'] == '1'])
show('chip_no_refund_but_E_firm', [s for s, r in latest.items() if r['p.ac.code'] == 'no_refund' and r['p.sc.E'] == 'firm'])
show('kyc_label_vs_mode', [[s, r['p.ki.mode'], r['p.ki.required_always']] for s, r in latest.items() if r['p.kyc.label'] == 'KYC обязателен' and (r['p.ki.mode'] == 'required') != (r['p.ki.required_always'] == '1')])
show('reviews_shown_equal_signal_field', review_equal)
show('reviews_shown_ge_100_but_signal_false', review_gap)
show('zero_firm_but_not_described', [s for s, r in latest.items() if r['p.refund.label'] == 'Возврат не описан'])
combos = {}
for r in rows:
    combos.setdefault(r['dom.cnt'], []).append(int(r['p.trust_score']))
show('same_counters_score_range', {k: [min(v), max(v), len(v)] for k, v in combos.items() if min(v) != max(v)})
order = sorted(rows, key=lambda r: int(r['cat_pos']))
keys = [(-int(r['p.available']), -int(r['p.trust_score'])) for r in order]
show('catalog_order_available_then_score', keys == sorted(keys))
show('fallback_hypothetical_true_over_all_signals', {'signals': len(SIG), 'min': min(z[2] for z in fallback), 'max': max(z[2] for z in fallback), 'sample': fallback[:5], 'note': 'denominator is an assumption, no null scores in data'})
show('code_markers', {
    'two_color_header': '>=70?"#00b774":"#ff652b"' in code,
    'default_version_v1_1': 'methodologyVersion:{default:"v1.1"}' in code,
    'fallback_text_present': 'Недостаточно данных' in code,
    'direction_three_colors': 'E>=70?"#00b774":E>=35?"#ff652b":"#f01d2b"' in code,
})
