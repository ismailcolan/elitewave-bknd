# GSTR-1 Filing Readiness Audit — October 2026

**Filer:** 33AANFE0019N1ZG (EliteWave360 Logistics)  
**Reference filing JSON:** `web/qrcode/33AANFE0019N1ZG_GSTR1_OCT-2026_10112026_231117.json`  
**Application audit period:** 01-10-2026 to 31-10-2026  
**Audit date:** 2026-12-02  
**Scope:** Evidence-based gap analysis; no change to billing master schema in this pass.

---

## 1. Executive Summary

| Area | Assessment |
|------|------------|
| **Overall readiness** | **Not ready** for GST portal–compatible JSON export from the app alone |
| **Internal compliance (MIS)** | **Moderate** — classification, register, B2B/HSN views usable with exceptions |
| **Data sufficiency (B2B GTA/GST logistics)** | **Partial** — invoice master + client GSTIN adequate for basic `b2b` + `hsn_b2b`; gaps on line items, doc summary, exclusions |
| **Critical gaps** | No JSON builder; no `doc_issue`; no `itms` line model; debit notes excluded from GSTR-1; filed vs app **count/tax mismatch** (12 vs 15 B2B) |
| **Reference JSON vs app** | Filed return contains **only** `b2b`, `hsn.hsn_b2b`, `doc_issue` — aligns with B2B-heavy filer; app still aggregates **15** section-4A vouchers vs **12** in JSON |

**Verdict:** Use current GSTR-1 screens for **reconciliation and exception triage**. Do **not** treat app return-view totals as equal to filed JSON until exclusion rules and JSON pipeline exist.

---

## 2. JSON Analysis (filed reference)

### 2.1 Root

| Field | Value | Meaning |
|-------|-------|---------|
| `gstin` | 33AANFE0019N1ZG | Filer GSTIN |
| `fp` | 102026 | Return period Oct 2026 (MMYYYY) |

### 2.2 Sections present

| Section | Content |
|---------|---------|
| `b2b[]` | 12 `ctin` groups, 12 invoices (one invoice each in sample) |
| `hsn.hsn_b2b[]` | 2 SAC rows: 996511, 996540 @ 18% |
| `doc_issue.doc_det[]` | Doc type 1: GST + GTA ranges; Doc type 2: RCM |

### 2.3 Sections absent (N/A for this filing)

`b2ba`, `b2cl`, `b2cs`, `cdnr`, `cdnur`, `exp`, `nil`, `at`, `txpd`, amendments, e-invoice blocks, etc.

### 2.4 B2B invoice shape (per `inv[]`)

| Field | Type / format | Purpose |
|-------|---------------|---------|
| `inum` | string | Document number (e.g. GTA/0042/26-27) |
| `idt` | DD-MM-YYYY | Invoice date |
| `val` | number | Invoice/total value (incl. tax) |
| `pos` | 2-char state code | Place of supply |
| `rchrg` | Y/N | Reverse charge |
| `inv_typ` | e.g. R | Invoice type |
| `itms[]` | array | Line items |
| `itms[].num` | int | Line number |
| `itms[].itm_det.txval` | number | Taxable per line |
| `itms[].itm_det.rt` | number | Rate % |
| `itms[].itm_det.iamt/camt/samt/csamt` | number | Tax components |

**Filed aggregates (computed from JSON):**

- B2B line `txval` sum: **485,712**
- Tax: IGST **37,700.10**, CGST **24,864.03**, SGST **24,864.03**
- HSN `txval`: 434,210 + 51,502 = **485,712** (matches B2B lines)

### 2.5 HSN row shape

`hsn_sc`, `rt`, `txval`, `iamt`, `camt`, `samt`, `csamt`, `uqc`, `qty`, `user_desc`

### 2.6 Document summary

| doc_num | Series | from | to | totnum | cancel | net_issue |
|---------|--------|------|-----|--------|--------|-----------|
| 1 | GST | GST/0096/26-27 | GST/0099/26-27 | 4 | 0 | 4 |
| 1 | GTA | GTA/0042/26-27 | GTA/0051/26-27 | 10 | 2 | 8 |
| 2 | RCM | RCM/002/26-27 | RCM/002/26-27 | 1 | 0 | 1 |

---

## 3. Application Data Analysis

### 3.1 Data sources (GSTR-1 collector)

| Voucher type | Table / source | Persisted tax fields |
|--------------|----------------|----------------------|
| GTA/GST invoice | `billing_invoice_master`, `billing_invoice_details` | `taxable_value`, `cgst/sgst/igst_amount`, `grand_total`, `invoice_series`, `status` |
| Credit note (client) | `billing_note_master`, `billing_note_lines` | `against_invoice_id`, taxes, `note_type=CN` |
| Debit note | `billing_note_master` | Collected but **not classified into 9B** |
| Receipt / advance | `billing_receipt_master` | Advance → 11A when unmatched lines |
| GCN / booking | `transaction_*` | Not relevant (inventory) |
| Purchases / RCM expense | `vendor_bill`, `general_expense_header` | Not relevant (other returns / accounting) |

### 3.2 Client master (`client`)

| Field | GSTR-1 use |
|-------|------------|
| `gst_no` | Recipient GSTIN (`ctin`) |
| `gst_registration_type` | B2B vs B2C bucket |
| `state` | POS derivation with GSTIN |

No invoice-level `place_of_supply` column on `billing_invoice_master`.

### 3.3 October 2026 — SQL facts (final invoices)

- Count: **15** (9 GTA, 6 GST)
- Taxable: **566,562** | IGST: **91,037** | CGST/SGST: **5,472** each | Grand: **668,543**
- All 15 joined clients classified **REGISTERED** in audit script

### 3.4 GSTR-1 classifier (same period)

- Included in return: **15** (4 no_action, 11 action_pending)
- Section **4A** vouchers: **15** (same taxable/tax totals as SQL)
- Credit notes in period: **0** in section 9B

---

## 4. Field Comparison Report (selected)

| GST JSON | App source | Status | Notes |
|----------|------------|--------|-------|
| `gstin` | `company.gst_no` | AVAILABLE | Via `gstr1_company_context` |
| `fp` | derived from period | PARTIAL | App uses custom from/to; must map to MMYYYY |
| `b2b[].ctin` | `client.gst_no` | PARTIAL | Validation + action_pending flags |
| `inv.inum` | `billing_invoice_master.invoice_no` | AVAILABLE | |
| `inv.idt` | `invoice_date` | AVAILABLE | Format already d-m-Y |
| `inv.val` | `grand_total` | AVAILABLE | |
| `inv.pos` | `gstr1_derive_state_code()` | PARTIAL | Not stored on invoice; override N/A |
| `inv.rchrg` | — | MISSING | Default `N` if all outward non-RCM |
| `inv.inv_typ` | — | MISSING | Default `R` for regular B2B |
| `inv.itms[]` | — | MISSING | App uses **header totals only**; JSON has 1 line/inv in filing |
| `itm_det.rt` | derived taxable/gst | PARTIAL | Rate from header; can derive single line |
| `hsn.hsn_b2b` | `gstr1_sac_for_invoice_series()` | PARTIAL | SAC by series not per GST series description in filed HSN row 2 |
| `hsn.qty` | counter in aggregates | PARTIAL | Filed shows **0**; app counts vouchers |
| `doc_issue` | — | **MISSING** | Requires serial aggregation by series + cancel counts |
| `cdnr` | CN in `billing_note_master` | PARTIAL | CN supported in code path to 9B; none in Oct filing |
| DN `cdnr` | DN collected | **MISSING** | Classifier forces DN → not_relevant |

---

## 5. Missing Fields Report

### Must have for parity with Oct filed JSON

1. **`doc_issue`** builder (GST/GTA/RCM series, cancel, net)
2. **`b2b[].inv[].itms[]`** — at minimum **one synthetic line** per invoice from master totals (or real lines from `billing_invoice_details`)
3. **`rchrg`, `inv_typ`** — constants or invoice flags
4. **Filing inclusion rules** — why 3 invoices in DB were omitted from filed JSON (see §7)

### Conditional / business not in Oct file

CDNUR, B2CS, EXP, nil, advances — implement when transactions exist; classifier has hooks for 5A, 7, 8A, 11A.

---

## 6. Workflow Analysis

| Step | App | Gap |
|------|-----|-----|
| Select GSTIN / period | Yes | |
| Fetch vouchers | Yes | `gstr1_collect_vouchers` |
| Classify B2B/B2C | Yes | Simplified; many UI sections always 0 |
| Exceptions | Yes | `action_pending` / `uncertain` |
| HSN / B2B views | Yes | MIS only |
| **Generate filing JSON** | **No** | |
| **Schema validate** | **No** | |
| **Export / download** | **No** | |
| Filing ARN | Manual table `gstr1_filing_meta` | No portal sync |

---

## 7. Accounting Validation (Oct 2026)

### 7.1 App vs filed B2B count

| Source | Invoices | Taxable (approx) |
|--------|----------|------------------|
| Filed JSON `b2b` | **12** | **485,712** (line txval) |
| App/SQL finals | **15** | **566,562** |
| **Difference** | **3** | **80,850** |

**Invoices in DB not in filed JSON:**

| Invoice | Date | Taxable |
|---------|------|---------|
| GST/0004/26-27 | 01-10-2026 | 11,950 |
| GTA/0014/26-27 | 24-10-2026 | 60,800 |
| GST/0079/26-27 | 26-10-2026 | 8,100 |
| **Sum** | | **80,850** |

All three are `status=final`, REGISTERED clients — **exclusion was not due to missing data in DB**. Likely **manual filing policy**, amendment elsewhere, or filed before posting. **NEEDS VALIDATION** with accounts team.

### 7.2 HSN reconciliation

| | Filed JSON | App (included 4A) |
|---|------------|-------------------|
| SAC 996511 txval | 434,210 | 512,410 (9 GTA-class vouchers in app) |
| SAC 996540 txval | 51,502 | 36,269 + 9,275 + 8,608 (split across GST series in app UI) |

Filed uses **two** HSN rows; app UI may split GST SAC **996540** into multiple rate buckets — mapping policy must be fixed before JSON export.

### 7.3 Tax split

Filed IGST **37,700** vs app **91,037** — difference driven by extra 3 invoices and inter-state mix. App classifier flags many invoices **action_pending** due to IGST vs POS mismatch rules — consistent with high IGST in app totals.

---

## 8. Recommended UI Changes

| Screen | Change |
|--------|--------|
| GSTR-1 main | **Export JSON preview** + validation summary |
| GSTR-1 | **Inclusion toggle** / “Filed vs all eligible” filter |
| Invoice | Optional POS override, RCM flag, export type (future) |
| Credit / debit note | Link to 9B preview; surface DN in return when policy set |
| Filing meta | UI to record ARN after manual upload |

---

## 9. Recommended Backend Changes

| Component | Change |
|-----------|--------|
| `gstr1_filing_json.php` (new) | Build `b2b`, `hsn`, `doc_issue` from classified vouchers |
| `gstr1_data.php` | `cmd=filing_json` + `cmd=validate_filing` |
| `gstr1_doc_issue.php` (new) | Serial ranges from `billing_invoice_master` + cancelled |
| Classification | Opt-in DN → 9B; document exclusion list for filing |
| `itms` builder | Single line from master or aggregate `billing_invoice_details` |
| Tests | Golden test vs `qrcode/...OCT-2026...json` |

---

## 10. Priority Implementation Plan

### P0 — Critical (accurate filing JSON)

1. Filing JSON builder (`b2b`, `hsn_b2b`, `doc_issue`)
2. Document summary (`doc_issue`) with cancel counts
3. `itms` / line derivation from invoice master
4. Export download + period `fp` mapping
5. Document **exclusion rules** (12 vs 15 invoices)

### P1 — High

6. JSON schema validation (offline tool compatible structure)
7. CDNR for client credit notes (and debit notes if required)
8. HSN aggregation policy (2-row vs multi-row)
9. POS storage or locked derivation rules

### P2 — Medium

10. B2CS / B2CL if unregistered B2C volume
11. Advance 11A/11B automation
12. Amendment sections

### P3 — Low

13. Portal API / ARN sync
14. E-invoice integration fields

---

## 11. Final Readiness Assessment

| Criterion | Score | Comment |
|-----------|-------|---------|
| Data completeness | 65% | Core B2B invoice + client GSTIN present |
| Classification correctness | 70% | Good for logistics; DN wrong bucket; 11 action_pending |
| Calculation accuracy | 75% | Header-level tax matches SQL; line-level unproven |
| Workflow completeness | 40% | No export/validate |
| **JSON generation readiness** | **25%** | **No builder; material total/count gap vs filed JSON** |

---

## Appendix A — Filed invoice numbers (12)

GTA/0042, GTA/0045, GTA/0046, GTA/0047, GTA/0048, GTA/0049, GTA/0050, GTA/0051, GST/0096, GST/0097, GST/0098, GST/0099

## Appendix B — Key code paths

- Collection: `web/include/gstr1_collect_vouchers.php`
- Classification: `web/include/gstr1_classification_service.php`
- Aggregates: `web/include/gstr1_aggregates.php`
- API: `web/gstr1_data.php`
- **Filing JSON (P0 starter):** `web/include/gstr1_filing_json.php`, `web/gstr1_export_json.php`, GSTR-1 buttons **Export JSON (preview)** / **(filing-ready)**

### Post-audit implementation note

| Export mode | Oct-2026 B2B count | Notes |
|-------------|-------------------|--------|
| Preview (all 4A) | **15** | Includes GST/0004, GTA/0014, GST/0079 — filed JSON had **12** |
| Filing-ready only | **4** | Only `included_sub=no_action` with clean exceptions |

Compare preview output to `web/qrcode/33AANFE0019N1ZG_GSTR1_OCT-2026_10112026_231117.json` before portal upload.