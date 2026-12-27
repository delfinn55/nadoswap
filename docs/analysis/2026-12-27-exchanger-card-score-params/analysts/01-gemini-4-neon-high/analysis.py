import json
import re
import sys
from collections import Counter


def find_dataset_text(docs):
    for doc in docs.values():
        text = doc.get("text", "")
        if "[VOCAB]" in text and "[EXCHANGERS_74]" in text:
            return text
    raise RuntimeError("Dataset document with [VOCAB] and [EXCHANGERS_74] not found")


def parse_dataset(text):
    lines = text.splitlines()
    sections = {}
    cur = None
    meta = []
    for line in lines:
        if line.startswith("[") and line.endswith("]"):
            cur = line[1:-1]
            sections[cur] = []
        elif cur is None:
            meta.append(line)
        else:
            if line.strip():
                sections[cur].append(line)

    vocab = {}
    for line in sections["VOCAB"]:
        k, v = line.split("=", 1)
        vocab[k] = v

    def decode_row(cols, raw_line):
        parts = raw_line.split("|")
        return {c: vocab.get(p, p) for c, p in zip(cols, parts)}

    ex_cols = sections["EXCHANGERS_74"][0].split("|")
    exchangers = [decode_row(ex_cols, ln) for ln in sections["EXCHANGERS_74"][1:]]

    sc_cols = sections["SCORE_CHANGES_71"][0].split("|")
    score_changes = [decode_row(sc_cols, ln) for ln in sections["SCORE_CHANGES_71"][1:]]

    df_cols = sections["CROSS_SNAPSHOT_DIFFS_80"][0].split("|")
    diffs = [decode_row(df_cols, ln) for ln in sections["CROSS_SNAPSHOT_DIFFS_80"][1:]]

    return meta, vocab, exchangers, score_changes, diffs


def calc_trust_score(row):
    score = 50
    score += {"manual_review": 4, "freeze": -14, "": 0}[row["c.aml_outcome"]]
    score += {"described": 8, "unclear": 0, "denied": 0, "": 0}[row["c.aml_recover_path"]]
    score += {"optional": 2, "depends_on_amount": 2, "required": -2, "": 0}[row["c.kyc_mode"]]
    if row["c.kyc_refund_aml_no_kyc"] == "1":
        score += 4
    for sc, w in (("A", 1), ("B", 2), ("C", 3), ("E", 4), ("F", 3)):
        if row[f"p.sc.{sc}"] == "firm":
            score += w
    disp = int(row["c.open_disputes_count"] or "0")
    if disp == 1:
        score -= 6
    elif disp == 2:
        score -= 10
    elif disp > 2:
        raise ValueError(f"Unexpected disputes count: {disp}")
    return score


def expected_tier(score):
    if score >= 85:
        return "max"
    if score >= 70:
        return "high"
    if score >= 35:
        return "moderate"
    if score >= 1:
        return "risk"
    return "none"


def expected_verdict(score):
    if score >= 85:
        return "Максимальный уровень доверия"
    if score >= 70:
        return "Высокий уровень доверия"
    if score >= 35:
        return "Умеренный уровень доверия"
    if score >= 1:
        return "Низкий уровень доверия"
    return "Недостаточно данных"


UNITS = {
    "hours": ("час", "часа", "часов"),
    "days": ("день", "дня", "дней"),
    "business_days": ("рабочий день", "рабочих дня", "рабочих дней"),
    "months": ("месяц", "месяца", "месяцев"),
}


def fmt_chip_term(term):
    s = term["max"]
    if isinstance(s, int) or (isinstance(s, float) and s.is_integer()):
        si = int(s)
        p = 2 if 11 <= si % 100 <= 14 else (0 if si % 10 == 1 else (1 if 2 <= si % 10 <= 4 else 2))
        u_str = str(si)
    else:
        p = 1
        u_str = str(s).replace(".", ",")
    unit_word = UNITS[term["unit"]][p]
    mn = term.get("min")
    if mn is not None and mn != s:
        mn_str = str(int(mn)) if (isinstance(mn, int) or (isinstance(mn, float) and mn.is_integer())) else str(mn).replace(".", ",")
        rng = f"{mn_str}–{u_str}"
    else:
        rng = u_str
    return f"за {rng} {unit_word}"


TS3_CHIPS = {
    "no_refund": ("Проверка KYC и AML: могут не вернуть", "S3"),
    "refund_no_docs": ("Проверка KYC и AML: вернут без документов", "S4"),
    "refund_after_docs": ("Проверка KYC и AML: вернут после документов", "S1"),
    "service_decides": ("Проверка KYC и AML: решает сервис", "S1"),
    "not_described": ("Проверка KYC и AML: порядок возврата не описан", "S1"),
}


def expected_policy_chips(row):
    cov = max(0, min(6, int(row["p.ri.coverage_score"] or "0")))
    code = row["p.ac.code"] or "not_described"
    label, style = TS3_CHIPS[code]
    suffix = ""
    if row["p.ac.chip_term"]:
        ct = json.loads(row["p.ac.chip_term"])
        if ct.get("firm") is True and code in ("refund_no_docs", "refund_after_docs"):
            suffix = " " + fmt_chip_term(ct)
    return f"Возврат: {cov} из 6 [S1]; {label}{suffix} [{style}]"


SC_MAP = {
    "неверная сумма или сеть": 1,
    "задержка платежа": 2,
    "сбой обменника": 3,
    "после AML-проверки": 4,
    "отмена до обработки": 3,
}


def parse_cause_delta(cause):
    total = 0
    unknown = []
    for raw_part in cause.split("; "):
        part = raw_part.strip()
        if not part:
            continue
        if part.startswith("Исход AML:"):
            body = part.split(":", 1)[1].split("(")[0].strip()
            a, b = [x.strip() for x in body.split("→")]
            mp = {"не описан": 0, "решает сервис": 4, "заморозка": -14}
            total += mp[b] - mp[a]
        elif part.startswith("Выход из AML-проверки:"):
            body = part.split(":", 1)[1].split("(")[0].strip()
            a, b = [x.strip() for x in body.split("→")]
            mp = {"не описан": 0, "описан": 8}
            total += mp[b] - mp[a]
        elif part.startswith("KYC:"):
            body = part.split(":", 1)[1].split("(")[0].strip()
            a, b = [x.strip() for x in body.split("→")]
            mp = {"не описан": 0, "по риску или сумме": 2, "обязателен всем": -2}
            total += mp[b] - mp[a]
        elif part.startswith("Возврат по AML без KYC:"):
            body = part.split(":", 1)[1].split("(")[0].strip()
            a, b = [x.strip() for x in body.split("→")]
            mp = {"не описано": 0, "нет": 0, "да": 4}
            total += mp[b] - mp[a]
        elif part.startswith("Возврат обещан твёрдо:"):
            for name in re.findall("«([^»]+)»", part):
                total += SC_MAP[name]
        elif part.startswith("Возврат больше не обещан твёрдо:"):
            for name in re.findall("«([^»]+)»", part):
                total -= SC_MAP[name]
        elif part.startswith("Открыто споров на BestChange: 2"):
            total -= 10
        elif part.startswith("Открыт спор на BestChange"):
            total -= 6
        elif part.startswith("Спор на BestChange разрешён"):
            total += 4 if "+4" in part else 6
        else:
            unknown.append(part)
    return total, unknown


def main():
    docs = json.load(sys.stdin)
    text = find_dataset_text(docs)
    _, _, exchangers, score_changes, diffs = parse_dataset(text)

    by_slug = {r["slug"]: r for r in exchangers}
    diff_by_snap = {i: [] for i in range(9)}
    for d in diffs:
        diff_by_snap[int(d["snap"])].append(d)

    total_666 = 0
    formula_matches_666 = 0
    tier_matches_666 = 0
    diff_consistency_errors = 0
    tier_counts_666 = Counter()
    non_score_diff_rows = 0

    for snap_id in range(9):
        snap_rows = {slug: dict(row) for slug, row in by_slug.items()}
        for d in diff_by_snap[snap_id]:
            row = snap_rows[d["slug"]]
            has_score_chg = False
            for item in d["changes_vs_latest"].split("; "):
                col, rest = item.split("=", 1)
                old_v, new_v = rest.split("->", 1)
                if row.get(col) != new_v:
                    diff_consistency_errors += 1
                row[col] = old_v
                if col in ("p.trust_score", "c.trust_score"):
                    has_score_chg = True
            if not has_score_chg:
                non_score_diff_rows += 1
        for row in snap_rows.values():
            total_666 += 1
            pred = calc_trust_score(row)
            actual_p = int(row["p.trust_score"])
            actual_c = int(row["c.trust_score"])
            if pred == actual_p == actual_c:
                formula_matches_666 += 1
            if expected_tier(actual_p) == row["p.trust_tier"]:
                tier_matches_666 += 1
            tier_counts_666[row["p.trust_tier"]] += 1

    sc_total = len(score_changes)
    sc_transitions = 0
    sc_transition_matches = 0
    sc_with_cause = 0
    sc_unknown_clauses = 0
    sc_ver_counts = Counter()
    sc_snaps_counts = Counter()
    for r in score_changes:
        sc_ver_counts[r["ver"]] += 1
        sc_snaps_counts[r["snaps"]] += 1
        if r["cause"]:
            sc_with_cause += 1
            delta, unk = parse_cause_delta(r["cause"])
            sc_unknown_clauses += len(unk)
            if r["old"] != "":
                sc_transitions += 1
                if delta == int(r["new"]) - int(r["old"]):
                    sc_transition_matches += 1

    sub_matches = Counter()
    dom_matches = Counter()
    cat_rows_nonempty = 0
    cat_rows_matches = 0
    cat_chips_matches = 0
    signal_rule_matches = Counter()
    aml_code_by_outcome = {"freeze": Counter(), "manual_review": Counter()}
    reviews_mismatch = 0
    reviews_ge100_fail_min100 = []
    review_reasons_mismatch = 0
    kyc_always_vs_optional = []
    kyc_req_vs_not_always = []
    sub_dists = {k: Counter() for k in ("refunds", "kyc_aml", "reviews", "service")}

    for r in exchangers:
        score = int(r["p.trust_score"])
        firm_cnt = sum(1 for sc in "ABCDEF" if r[f"p.sc.{sc}"] == "firm")
        cov = int(r["p.ri.coverage_score"])
        aml_kyc_cnt = sum(
            1 for k in (
                "s.aml.aml_outcome_freeze", "s.aml.aml_outcome_manual_review",
                "s.aml.aml_outcome_refund", "s.aml.aml_outcome_unclear",
                "s.kyc.kyc_not_required", "s.kyc.kyc_outcome_described",
            ) if r[k] == "1"
        )
        rev_cnt = sum(
            1 for k in ("s.reviews.min_reviews_100", "s.reviews.no_negative_7d", "s.reviews_disputes.no_negative_30d")
            if r[k] == "1"
        )
        if r["s.reviews_disputes.no_disputes"] == "1" and r["p.disputes_state"] != "untracked":
            rev_cnt += 1
        qual_cnt = sum(
            1 for k in ("s.quality.no_delay_complaints", "s.quality.no_support_silence")
            if r[k] == "1"
        )
        pred_cnt = f"{cov}/6,{aml_kyc_cnt}/6,{rev_cnt}/4,{qual_cnt}/2"
        act_parts = r["dom.cnt"].split(",")
        pred_parts = pred_cnt.split(",")
        for idx, name in enumerate(("refunds", "kyc_aml", "reviews", "service")):
            if act_parts[idx] == pred_parts[idx]:
                sub_matches[name] += 1
            sub_dists[name][act_parts[idx]] += 1
        if pred_cnt == r["dom.cnt"] and firm_cnt == cov:
            sub_matches["all_4"] += 1

        if r["dom.ht"] == r["p.trust_score"]:
            dom_matches["ht"] += 1
        if r["dom.hs"] == ("S2" if score >= 70 else "S0"):
            dom_matches["hs"] += 1
        if r["dom.vd"] == expected_verdict(score):
            dom_matches["vd"] += 1
        if r["dom.ch"] == expected_policy_chips(r):
            dom_matches["ch"] += 1
        if r["dom.ct"] == "":
            dom_matches["ct_same_as_hdr"] += 1

        chips = r["cat.chips"]
        unavail_ok = ("Временно недоступен [--unavailable]" in chips) == (r["p.available"] == "0")
        lic_ok = ("Есть лицензия []" in chips) == (r["p.has_license"] == "1")
        if r["p.disputes_state"] == "untracked":
            disp_ok = "Споры: не отслеживаются []" in chips
        elif int(r["p.open_disputes"]) > 0:
            disp_ok = f"{r['p.open_disputes']} спор [--warning]" in chips
        else:
            disp_ok = "Нет споров []" in chips
        if unavail_ok and lic_ok and disp_ok:
            cat_chips_matches += 1

        if r["cat.rows"]:
            cat_rows_nonempty += 1
            parts = r["cat.rows"].split("; ")
            t_ok = parts[0] == f"Trust Score {score} [--{r['p.trust_tier']}  --trust]"
            r_ok = True
            if len(parts) > 1 and parts[1].startswith("Возврат "):
                rs = int(r["p.refund.score"])
                exp_r = f"Возврат {rs} из 6 · {r['p.refund.label']} []" if rs > 0 else f"Возврат {r['p.refund.label']} []"
                r_ok = parts[1] == exp_r
            if t_ok and r_ok:
                cat_rows_matches += 1

        if (r["s.aml.aml_outcome_refund"] == "1") == (r["c.aml_recover_path"] == "described"):
            signal_rule_matches["aml_outcome_refund_eq_described"] += 1
        if (r["s.kyc.kyc_outcome_described"] == "1") == (r["c.kyc_freeze_on_refusal"] == "1"):
            signal_rule_matches["kyc_outcome_described_eq_freeze"] += 1
        if (r["s.kyc.kyc_not_required"] == "1") == (r["c.kyc_mode"] != "required" and r["c.kyc_required_always"] != "1"):
            signal_rule_matches["kyc_not_required_rule"] += 1
        if (r["s.reviews.min_reviews_100"] == "1") == (int(r["c.total_reviews_count"]) >= 100):
            signal_rule_matches["min_reviews_100_rule"] += 1

        if r["p.aml.label"] == ("Могут заморозить средства" if r["c.aml_outcome"] == "freeze" else "На усмотрение сервиса"):
            dom_matches["cat_aml_label"] += 1

        aml_code_by_outcome[r["c.aml_outcome"]][r["p.ac.code"] or "not_described"] += 1
        if r["p.ac.review_reasons"]:
            review_reasons_mismatch += 1
        if r["c.kyc_required_always"] == "1" and r["c.kyc_mode"] == "optional":
            kyc_always_vs_optional.append(r["slug"])
        if r["c.kyc_required_always"] != "1" and r["c.kyc_mode"] == "required":
            kyc_req_vs_not_always.append(r["slug"])

        m_rev = re.search("([0-9]+) отзыв", r["dom.hm"])
        if m_rev:
            hdr_rev = int(m_rev.group(1))
            c_rev = int(r["c.total_reviews_count"])
            if hdr_rev != c_rev:
                reviews_mismatch += 1
            if hdr_rev >= 100 and c_rev < 100:
                reviews_ge100_fail_min100.append({"slug": r["slug"], "hdr": hdr_rev, "canonical": c_rev})

    ordered = sorted(exchangers, key=lambda x: int(x["cat_pos"]))
    avail_cnt = sum(1 for x in ordered if x["p.available"] == "1")
    sort_ok = all(
        (int(ordered[i]["p.available"]), int(ordered[i]["p.trust_score"])) >=
        (int(ordered[i + 1]["p.available"]), int(ordered[i + 1]["p.trust_score"]))
        for i in range(len(ordered) - 1)
    )

    out = {
        "snapshots_records": total_666,
        "formula_matches_666": formula_matches_666,
        "tier_matches_666": tier_matches_666,
        "diff_rows_total": len(diffs),
        "diff_rows_without_score_change": non_score_diff_rows,
        "diff_consistency_errors": diff_consistency_errors,
        "tier_counts_666": dict(tier_counts_666),
        "score_changes": {
            "total": sc_total,
            "transitions": sc_transitions,
            "transition_matches": sc_transition_matches,
            "with_cause": sc_with_cause,
            "unknown_clauses": sc_unknown_clauses,
            "versions": dict(sc_ver_counts),
            "snaps_presence": dict(sc_snaps_counts),
        },
        "sub_counters_74": dict(sub_matches),
        "sub_counter_distributions": {k: dict(v) for k, v in sub_dists.items()},
        "signal_derivations_74": dict(signal_rule_matches),
        "ssr_card_matches_74": dict(dom_matches),
        "catalog_verification": {
            "cat_chips_matches": cat_chips_matches,
            "cat_rows_nonempty": cat_rows_nonempty,
            "cat_rows_matches": cat_rows_matches,
            "available_count": avail_cnt,
            "unavailable_count": len(ordered) - avail_cnt,
            "sort_by_available_then_score_ok": sort_ok,
        },
        "discrepancies": {
            "aml_code_by_outcome": {k: dict(v) for k, v in aml_code_by_outcome.items()},
            "review_reasons_scenario_e_mismatch_count": review_reasons_mismatch,
            "kyc_always_vs_optional": kyc_always_vs_optional,
            "kyc_required_vs_not_always": kyc_req_vs_not_always,
            "header_vs_canonical_reviews_mismatch": reviews_mismatch,
            "header_ge100_but_fail_min100": reviews_ge100_fail_min100,
        },
    }
    print(json.dumps(out, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()
