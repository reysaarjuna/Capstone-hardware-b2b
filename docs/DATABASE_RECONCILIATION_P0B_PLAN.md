# P0-B Plan — Existing Database Reconciliation

**Status:** Plan/read-only; no active database or staging instance was accessed or changed, no SQL was executed, and no source, migration, configuration, or backup was changed.  
**Prepared:** 23 December 2026  
**Scope:** plan a data-preserving reconciliation of existing MySQL databases to the approved P0-A clean-install schema. This document is not authorization to run a migration.

## Technical Review Changes

This revision incorporates the Lead Developer's technical review:

- Added schema-aware preflight gates and Profiles A–E so nominal queries only run when their exact tables and columns exist.
- Added an explicit duplicate-name hard gate before expected-vs-recorded comparison, including pending, extra/unknown, `Ran`-but-missing-schema-object, `Ran`-but-different, object-present-but-unrecorded, and `NOT_VERIFIABLE` classifications; no procedure edits the `migrations` table.
- Clarified that the 14 migration names are a repository baseline only; each target requires its own verified release manifest and immutable migration artifacts before normal ledger/schema classification.
- Made metadata discovery manifest-driven, with explicit missing/unmapped/type-mismatch outcomes and complete per-category coverage requirements. A successful query alone is not evidence of complete visibility.
- Split evaluation of the status index, `total` default, `total_amount` expansion, and post-backfill nullability into separate gated changes.
- Strengthened the prohibition on inferred or automatic historical nominal backfills, recalculations, and transaction deletion.
- Expanded metadata checks for target identity, full column/index attributes, primary/unique/foreign-key/check constraints, FK rules, all manifest-table partitions, trigger/routine/parameter/event/view metadata and definition fingerprints, MySQL version, SQL mode, and evidence of past `foreign_key_checks` changes. Unsupported metadata or insufficient privileges are explicitly `UNVERIFIED` and fail closed.
- Classified application consumers as found/not found within reviewed repository scope or not verifiable externally.

## 1. Executive Summary

The P0-A implementation report records a prior clean-install run on a MySQL 8.4.3 disposable database. That reported result does **not** verify P0-B staging or any current existing database, nor does changing an already-run historical migration update an existing database.

The last recorded read-only status for the configured database showed all 14 repository migrations as `Ran` in batches 1–7. The last known active-schema snapshot is close to the P0-A target, but differs at least in:

- `orders.total` has default `0.00` in the old active snapshot; P0-A target has no default.
- The old active snapshot did not show `orders_status_index`; P0-A clean install creates it.

The last known `order_items` columns and foreign-key actions match P0-A. These are **historical observations, not current facts for every team member’s database**. This planning phase did not connect to any database, so current ledger state, row counts, data anomalies, MySQL version, and schema on each developer’s machine remain unknown.

Recommended approach:

1. Before any later migration run, classify the target using both its migration ledger and a read-only schema fingerprint. Do not rely on ledger status alone.
2. Obtain an owner-approved, verified backup and restore it to isolated staging. Run all data checks there using aggregate-only `SELECT` queries.
3. Use a new forward-only migration for recognized schema drift. Do not edit historical migrations or manipulate the `migrations` table.
4. Do not auto-resolve any conflicting, null, zero, negative, orphaned, or unknown-status transaction data without an approved and evidenced rule.
5. Abort before DDL for partial/unrecognized states, failed integrity checks, or an unverified restore.

## 2. Current Known State

### Repository facts and historical records (not verified in this phase)

- P0-A’s [implementation report](P0A_IMPLEMENTATION_REPORT.md) records a clean MySQL 8.4.3 disposable run: 14 migrations completed, both order tables were inspected, and the approved target foreign keys were observed.
- The [final P0-A review](P0A_FINAL_REVIEW.md) found one repository order-creation path: API checkout writes `total_amount` and `total` from the same value.
- Consumer inventory is classified by evidence scope; a repository search is not proof about external consumers:

| Classification | Findings for `total` / `total_amount` |
|---|---|
| `FOUND_IN_REPOSITORY` | `Order` model/fillable/casts; API checkout controller writes both fields; admin dashboard and reports consume `total_amount`; checkout success Blade displays `total_amount`; Eloquent serialization can include model attributes in JSON responses. |
| `NOT_FOUND_IN_REPOSITORY` | In the source areas previously reviewed, no additional writer/consumer was found in service, dedicated API resource, jobs/queues, events/listeners/scheduled tasks, seeders/factories/fixtures, import/export, raw SQL, or JavaScript for these order columns. This means only “not found in the repository scope searched.” |
| `NOT_VERIFIABLE_EXTERNALLY` | Deployed API clients, mobile applications, BI/manual reports, operational scripts, third-party integrations, and any untracked/out-of-repository import/export or scheduled process. The application owner must confirm these; do not infer absence from repository search. |

- The [technical audit](TECHNICAL_AUDIT.md) and prior migration-status output recorded these 14 migrations as `Ran`, batches 1–7:

| Batch | Migration name | Last known status |
|---:|---|---|
| 1 | `0001_01_01_000000_create_users_table` | Ran |
| 1 | `0001_01_01_000001_create_cache_table` | Ran |
| 1 | `0001_01_01_000002_create_jobs_table` | Ran |
| 1 | `2026_11_10_174309_create_personal_access_tokens_table` | Ran |
| 2 | `2026_11_10_180705_create_categories_table` | Ran |
| 2 | `2026_11_10_180716_create_products_table` | Ran |
| 3 | `2026_11_10_181938_create_carts_table` | Ran |
| 3 | `2026_11_10_181949_create_cart_items_table` | Ran |
| 3 | `2026_11_10_181958_create_orders_table` | Ran |
| 3 | `2026_11_10_182006_create_order_items_table` | Ran |
| 4 | `2026_11_14_194326_add_total_to_orders_table` | Ran |
| 5 | `2026_11_15_162241_add_payment_verification_columns_to_orders_table` | Ran |
| 6 | `2026_11_15_162451_add_role_to_users_table` | Ran |
| 7 | `2026_11_15_170206_add_shipping_columns_to_orders_table` | Ran |

At that snapshot there were no pending repository migrations among those 14. No P0-B migration has been created. P0-A changed source files for three historical migrations, but the active database was not migrated; Laravel does not rerun an already-recorded migration because its source changed.

This is a historical report only, not a current ledger classification. For any future target, no `RAN`/`PENDING` interpretation is valid until the table/column checks and duplicate-name hard gate in Section 5 pass; if duplicate names exist, the entire ledger is `UNKNOWN/UNSAFE`.
- Prior read-only metadata reported an active `orders` table with 28 columns and `order_items` with 10 columns. The P0-A report records the same counts for its isolated clean schema.
- Prior active-schema metadata showed `orders.user_id` using `RESTRICT/NO ACTION`, `orders.verified_by` using `SET NULL`, `order_items.order_id` using `CASCADE`, and `order_items.product_id` using `SET NULL`.
- The existing worktree is dirty. This plan does not modify or infer ownership of other local changes.

### Assumptions for planning only

- The 14-row ledger snapshot refers to the previously configured active database, not every teammate’s local or staging database.
- The approved P0-A schema is the comparison target for this plan.
- Any existing monetary data and personal data must be treated as production-sensitive until the data owner classifies it.

### Not known and not checked in this phase

- Whether the previously observed database still has the same ledger/schema.
- Each teammate’s database state, migration rows, database name, row counts, backups, and MySQL version.
- The number or values of total conflicts, nulls, zeros, negatives, orphan references, or legacy statuses.
- Whether historical orders include discounts, tax, shipping adjustments, manual corrections, or external financial records not represented in current source columns.
- Whether external API consumers depend on either serialized total field.

No `.env` value or SQL backup content was accessed for this plan.

## 3. Migration Ledger Matrix

The ledger and physical schema are separate evidence. Laravel records a migration name/batch after `up()` completes; it does not fingerprint the file contents, prove that all expected columns still exist, or detect manual schema changes.

| Classification | Ledger evidence | Schema evidence | Gate/action |
|---|---|---|---|
| **Clean** | `migrations` table absent, or present and empty only in an explicitly disposable database | No application tables/data; no pre-existing business schema | Use the P0-A clean-install path only on a disposable DB. A production database must never be inferred clean from an empty ledger alone. |
| **Existing / known-normal** | All migrations in the verified target-release manifest recorded `Ran`; no unexplained additional entries or pending history | Complete release-derived object map and schema fingerprint match an approved existing profile; data checks pass | A new forward migration may run only after backup, staging rehearsal, and approval. |
| **Existing / drifted but recognized** | Ledger is complete, but column/default/index/FK fingerprint differs from an explicitly tested profile | All differences are enumerated and data preconditions pass | Reconcile only the allow-listed differences with forward DDL; otherwise abort. |
| **Partial** | A target-release manifest migration is absent, unexplained batch/order, or migration row says `Ran` while mapped objects are absent/different | Tables/columns may exist with some migrations pending, or schema may be only partly built | Stop before ordinary `artisan migrate`. An older pending migration executes before a later P0-B migration can protect it. Create a per-state recovery plan; do not edit migration history manually. |
| **Unknown / unsafe** | Duplicate migration names; names not attributable to a verified target release; unexplained ledger gaps; or no trustworthy ledger/manifest | Unexpected tables/columns, incompatible types, duplicate/unknown constraints, missing references, or unknown data shape | Fail closed before DDL. A migration from another valid release is not foreign solely because it is absent from this repository baseline. Duplicate names make the entire ledger `UNKNOWN/UNSAFE`; do not infer `RAN`/`PENDING`. |

**Previously reported snapshot only:** 14 `Ran`, 0 pending among the 14 repository migrations; it is not a current classification and must not be used unless the duplicate-name hard gate passes for the target.  
**Current result:** not rechecked because active-database access is prohibited.  
**Future P0-B migration:** not present and therefore not currently pending; after a reviewed migration is added, it will be pending on existing databases until specifically approved and run.

Before any later run, compare the ledger using a read-only query from Section 5 with the actual schema fingerprint. If any old migration is pending on an existing data-bearing database, do not assume the new migration will run first or make that history safe.

### Expected-vs-recorded ledger procedure

The 14 migration names in Section 2 are the **known repository baseline**, not a universal deployment manifest. For each authorized target, compare its complete ledger against the immutable migration manifest/artifacts for the application release actually deployed there. Do not classify a name as extra merely because it is absent from the current repository baseline; it may belong to a different valid release.

1. Follow the Section 5 order exactly: confirm `migrations` exists, validate required ledger columns, then check duplicate names. If names are duplicated, the whole ledger is `UNKNOWN/UNSAFE`; abort before any expected-vs-recorded interpretation. Do not infer `RAN` or `PENDING`.
2. Obtain and verify the target release manifest, including the exact migration names and artifact/version identity. If it is unavailable or cannot be tied to the target, classify ledger/schema mapping as `NOT_VERIFIABLE` and stop normal classification.
3. Only after the duplicate gate is clean and the release manifest is verified, compare all manifest migration names with all recorded names and batch values. Manifest names absent from the ledger are **pending**; recorded names absent from that release manifest are **additional to this release**, not automatically invalid. Investigate release/deployment provenance before classifying them.
4. Compare every recorded `Ran` migration with the complete schema-object inventory derived from that exact deployed artifact, not a minimum table/column sample. Record missing and differing objects separately. If the artifact or mapping is incomplete, classify affected mappings as `NOT_VERIFIABLE`; do not conclude ledger/schema consistency from partial evidence.
5. Classify each discrepancy without updating `migrations`:

| Comparison result | Classification and action |
|---|---|
| All release-manifest names recorded, no unexplained additional names, every mapped object matches, and the full fingerprint matches a tested profile | Ledger/schema consistent for that release/profile; continue preflight. |
| Manifest migration absent and its expected objects absent on a verified empty disposable DB | Potential clean-install state; only the separately approved clean path may apply. |
| Manifest migration absent but one or more expected objects exist | `OBJECT_PRESENT_BUT_UNRECORDED`; investigate manual/prior-release DDL and provenance; stop ordinary migration execution. |
| Migration recorded `Ran` but an expected object is missing | `RAN_BUT_OBJECT_MISSING`; ledger does not describe physical state; stop before DDL. |
| Migration recorded `Ran` but an expected definition, index composition, constraint, FK action, or other mapped property differs | `RAN_BUT_OBJECT_DIFFERS`; classify as drift and stop before DDL. |
| Duplicate name, unverified release manifest/artifact, incomplete object map, unexplained batch, or metadata unavailable | `UNKNOWN/UNSAFE` for duplicate names; otherwise `NOT_VERIFIABLE` until resolved. Do not infer `RAN`/`PENDING` from duplicates or claim consistency from a partial map. |
| Release-manifest migration pending on a populated existing database | Block ordinary `artisan migrate`: the old pending migration could execute before a later P0-B guard. Create a separately reviewed recovery procedure. |

Any state that cannot be mapped confidently to an approved profile is **unknown/fail-closed**, not an invitation to repair the ledger. The Section 5 SQL is a read-only comparison aid; no query there changes migration history.

## 4. Target Schema Fingerprint

This fingerprint is from P0-A’s clean MySQL 8.4.3 result. It is the target for comparison, not proof of any existing team database. Compare definitions semantically as well as by name; do not replace a functionally equivalent constraint solely to rename it.

The target's table engine, database/table charset, and collation must be captured from the verified P0-A disposable schema before implementation; this plan does not infer values that were not recorded. Compare those values against each existing database and explicitly approve any difference rather than silently normalizing it.

### `orders` — target: 28 columns

| Column(s) | Target definition |
|---|---|
| `id` | `BIGINT UNSIGNED`, primary key, auto-increment |
| `user_id` | `BIGINT UNSIGNED NOT NULL`, FK to `users.id`, delete `RESTRICT/NO ACTION` |
| `order_number` | `VARCHAR(50) NOT NULL`, unique |
| `status` | `VARCHAR(30) NOT NULL`, default `pending` |
| `recipient_name` | `VARCHAR(100) NOT NULL` |
| `recipient_phone` | `VARCHAR(20) NOT NULL` |
| `shipping_address` | `TEXT NOT NULL` |
| `shipping_city`, `shipping_province` | `VARCHAR(100) NOT NULL` |
| `shipping_postal_code` | `VARCHAR(10) NOT NULL` |
| `subtotal`, `shipping_cost`, `total`, `total_amount` | `DECIMAL(15,2) NOT NULL`; `shipping_cost` default `0.00`; other three without a default |
| `payment_status` | `VARCHAR(30) NOT NULL`, default `unpaid` |
| `payment_method` | `VARCHAR(50) NULL` |
| `notes` | `TEXT NULL` |
| `ordered_at` | `TIMESTAMP NULL` |
| `created_at`, `updated_at` | Nullable timestamps |
| `payment_proof` | `VARCHAR(255) NULL` |
| `payment_submitted_at`, `payment_verified_at` | `TIMESTAMP NULL` |
| `verified_by` | `BIGINT UNSIGNED NULL`, FK to `users.id`, delete `SET NULL` |
| `shipping_courier`, `tracking_number` | `VARCHAR(255) NULL` |
| `shipped_at`, `delivered_at` | `TIMESTAMP NULL` |

Target indexes reported by P0-A: `PRIMARY`; unique `orders_order_number_unique`; `orders_payment_status_index`; `orders_status_index`; composite `orders_user_id_status_index` on `(user_id, status)`; and the FK index `orders_verified_by_foreign`. Compare ordered columns and uniqueness, not just index names.

### `order_items` — target: 10 columns

| Column(s) | Target definition |
|---|---|
| `id` | `BIGINT UNSIGNED`, primary key, auto-increment |
| `order_id` | `BIGINT UNSIGNED NOT NULL`, FK to `orders.id`, delete `CASCADE` |
| `product_id` | `BIGINT UNSIGNED NULL`, FK to `products.id`, delete `SET NULL` |
| `product_name` | `VARCHAR(150) NOT NULL` |
| `sku` | `VARCHAR(100) NULL` |
| `price` | `DECIMAL(15,2) NOT NULL` |
| `quantity` | `INT UNSIGNED NOT NULL` |
| `subtotal` | `DECIMAL(15,2) NOT NULL` |
| `created_at`, `updated_at` | Nullable timestamps |

Target indexes reported by P0-A: `PRIMARY`, `order_items_order_id_foreign`, and `order_items_product_id_foreign`; the two latter indexes support the corresponding FKs. There is no `unit_price` column in the target.

### Known existing-vs-target differences from the previous snapshot

| Object | Previous active-schema observation | P0-A target | Status |
|---|---|---|---|
| `orders.total` default | `0.00` | No default | Known drift; assess writers and compatibility before changing default. |
| `orders_status_index` | Not present in the reported index list | Present | Known index drift; confirm the latest actual definition and query need. |
| Other `orders` fields and FK actions | Prior metadata showed the expected recipient/payment/shipping fields; `user_id RESTRICT`, `verified_by SET NULL` | As above | Appeared aligned in that snapshot; verify again on a clone. |
| `order_items` field contract and FK actions | `price`; nullable `product_id`/`sku`; order cascade; product set null | As above | Appeared aligned in that snapshot; verify again on a clone. |

Do not treat this short known-difference list as a complete fingerprint for any current database. Also inspect column defaults, precision, timestamp nullability, unique/index composition, FK update/delete rules, engine/collation, triggers, and unexpected extra columns.

## 5. Data Integrity Preflight SQL (SELECT-only)

**These are templates for an authorized, read-only run against an isolated staging clone only. They were not executed.** First verify the immutable release manifest/artifact and target identity. If the manifest/artifact is unavailable or cannot be tied to the target, classify the entire metadata scope as `NOT_VERIFIABLE`; do not substitute a static repository table list. If target identity cannot be proven, classify it `UNVERIFIED` and stop. Every metadata query must cover the complete manifest object set. Do not run any row-level aggregate until its table and every referenced column have been confirmed. Do not run these against the active database during this plan phase. Metadata output is schema/object metadata only; row preflight output must be aggregate/status values and must not contain customer data or per-row transaction values.

### Ledger and schema fingerprint

#### Server, table, column, and monetary-profile discovery

```sql
SELECT DATABASE() AS selected_schema,
       VERSION() AS mysql_version,
       @@version_comment AS server_version_comment,
       @@GLOBAL.hostname AS server_hostname,
       @@GLOBAL.port AS server_port,
       @@GLOBAL.server_uuid AS server_uuid,
       CURRENT_USER() AS metadata_account,
       @@SESSION.sql_mode AS session_sql_mode,
       @@GLOBAL.sql_mode AS global_sql_mode,
       @@SESSION.foreign_key_checks AS session_foreign_key_checks,
       @@GLOBAL.foreign_key_checks AS global_foreign_key_checks;
```

Record the expected schema, server/cluster identity, release ID, and permitted inspection account from the approved deployment record; compare them with this result before continuing. If a server variable is unsupported, the result is null/unavailable, or target identity cannot be established, classify identity as `UNVERIFIED` and stop. Do not publish raw account or infrastructure identifiers in a general report.

```sql
SELECT SCHEMA_NAME, DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME
FROM information_schema.SCHEMATA
WHERE SCHEMA_NAME = DATABASE();
```

`foreign_key_checks` reports only current settings; it cannot establish whether checks were disabled in the past. Review deployment/DB logs and configuration where available, and always run orphan checks against the clone. Existing orphan rows can persist even after checks are re-enabled.

The following `manifest_objects` CTE is a template for manifest `BASE TABLE` and `VIEW` objects: generate one row for each such object with its exact expected type. Other object kinds are compared against their corresponding catalogs below. Do not use the example placeholders as actual values. MySQL CTEs require MySQL 8.0+; on another version, use a separately reviewed SELECT-only equivalent or classify the comparison `UNVERIFIED`.

```sql
WITH manifest_objects AS (
    SELECT '<verified_object_name_1>' AS object_name,
           '<verified_object_type_1>' AS object_type
    UNION ALL
    SELECT '<verified_object_name_2>', '<verified_object_type_2>'
)
SELECT m.object_name AS manifest_object,
       m.object_type AS expected_type,
       t.TABLE_TYPE AS actual_type,
       t.ENGINE, t.ROW_FORMAT, t.TABLE_COLLATION, t.CREATE_OPTIONS
FROM manifest_objects AS m
LEFT JOIN information_schema.TABLES AS t
  ON t.TABLE_SCHEMA = DATABASE()
 AND t.TABLE_NAME = m.object_name
ORDER BY m.object_type, m.object_name;
```

Inventory actual tables, views, and other `TABLES` catalog entries independently to identify objects absent from the manifest. The `migrations` control table is inventoried by the ledger procedure and must not be mistaken for an application object solely because it is not in the application manifest.

```sql
SELECT TABLE_NAME, TABLE_TYPE, ENGINE, ROW_FORMAT,
       TABLE_COLLATION, CREATE_OPTIONS, TABLE_COMMENT
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_TYPE, TABLE_NAME;
```

```sql
WITH manifest_objects AS (
    SELECT '<verified_object_name_1>' AS object_name,
           '<verified_object_type_1>' AS object_type
    UNION ALL
    SELECT '<verified_object_name_2>', '<verified_object_type_2>'
)
SELECT t.TABLE_NAME, t.TABLE_TYPE, t.ENGINE, t.TABLE_COLLATION
FROM information_schema.TABLES AS t
WHERE t.TABLE_SCHEMA = DATABASE()
  AND t.TABLE_NAME <> 'migrations'
  AND NOT EXISTS (
      SELECT 1
      FROM manifest_objects AS m
      WHERE m.object_name = t.TABLE_NAME
  )
ORDER BY t.TABLE_TYPE, t.TABLE_NAME;
```

An actual table/view not mapped to the manifest is `ACTUAL_OBJECT_UNMAPPED`; a manifest object absent from `TABLES` is `MANIFEST_OBJECT_MISSING`; a name present with a different `TABLE_TYPE` is `OBJECT_TYPE_DIFFERS`. Investigate and fail closed; never drop or create an object automatically.

Use the following comparison to distinguish a same-name type mismatch from an actual object absent from the manifest:

```sql
WITH manifest_objects AS (
    SELECT '<verified_object_name_1>' AS object_name,
           '<verified_object_type_1>' AS object_type
    UNION ALL
    SELECT '<verified_object_name_2>', '<verified_object_type_2>'
)
SELECT m.object_name, m.object_type AS expected_type, t.TABLE_TYPE AS actual_type
FROM manifest_objects AS m
JOIN information_schema.TABLES AS t
  ON t.TABLE_SCHEMA = DATABASE()
 AND t.TABLE_NAME = m.object_name
WHERE t.TABLE_TYPE <> m.object_type
ORDER BY m.object_name;
```

Use the full manifest-derived table set in the following catalog queries. The placeholder `<VERIFIED_MANIFEST_TABLE_NAMES>` means the complete quoted list generated from the verified manifest; it is not a fixed repository list and must not be executed unreplaced.

```sql
SELECT TABLE_NAME, COLUMN_NAME, ORDINAL_POSITION,
       DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY, EXTRA,
       CHARACTER_MAXIMUM_LENGTH, CHARACTER_OCTET_LENGTH,
       NUMERIC_PRECISION, NUMERIC_SCALE, DATETIME_PRECISION,
       CHARACTER_SET_NAME, COLLATION_NAME, GENERATION_EXPRESSION,
       COLUMN_COMMENT, SRS_ID
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (<VERIFIED_MANIFEST_TABLE_NAMES>)
ORDER BY TABLE_NAME, ORDINAL_POSITION;
```

Verify version-specific catalog fields before running. If any required field is unsupported, unavailable, or hidden by privileges, record the affected category `UNVERIFIED` and stop; do not silently omit it.

Only after the verified manifest confirms `orders` is in scope, determine its nominal-column pattern without querying its rows. This query is an order-specific profile check, not a substitute for manifest-driven discovery:

```sql
SELECT
    EXISTS (
        SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'
    ) AS orders_table_exists,
    COALESCE(MAX(CASE WHEN COLUMN_NAME = 'total' THEN 1 ELSE 0 END), 0) AS total_present,
    COALESCE(MAX(CASE WHEN COLUMN_NAME = 'total_amount' THEN 1 ELSE 0 END), 0) AS total_amount_present
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders';
```

Assign one of these provisional profiles **only after** checking the complete required schema fingerprint:

| Profile | `orders` table | `total` | `total_amount` | Nominal-query gate |
|---|---|---|---|---|
| **A** | Present; otherwise-recognized schema | Present | Present | Both-column comparison is permitted only after confirming every column used by that specific query. |
| **B** | Present; otherwise-recognized schema | Present | Absent | Only queries that reference `total` and other confirmed columns may run. Never reference `total_amount`. |
| **C** | Present; otherwise-recognized schema | Absent | Present | Only queries that reference `total_amount` and other confirmed columns may run. Never reference `total`. |
| **D** | Present; otherwise-recognized schema | Absent | Absent | Skip nominal-value queries. Do not infer or add a source value during preflight. |
| **E** | Missing `orders`, partial or unrecognized shape, incompatible types/nullability, unexpected required objects, or any mismatch outside an approved profile | Any | Any | Stop all nominal/data-integrity row queries that rely on the unrecognized shape. Report the schema mismatch from metadata only; no changes. |

Profiles A–D describe only the presence of the two nominal columns; any other material mismatch overrides the result to **E**. A missing `orders` table is not Profile D. For E, report each missing/unexpected table or column and each type, nullability, default, index/unique, FK/action, engine, charset/collation, or dependency mismatch against the approved fingerprint. Do not run row queries or change the schema. Do not paste all SQL blocks into a single run: execute only blocks whose explicit prerequisites have passed.

Run ledger queries only in the ordered procedure below, after confirming the table/required columns and passing the duplicate-name hard gate. Run row preflight queries only after confirming each referenced table and column exists; an absent object is a classification signal, not a reason to create it during preflight.

```sql
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('orders', 'order_items')
ORDER BY TABLE_NAME, ORDINAL_POSITION;
```

This order-specific query is only an additional profile check after the manifest has confirmed both tables; it is not a substitute for the full manifest query above.

```sql
SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME,
       EXPRESSION, SUB_PART, COLLATION, INDEX_TYPE,
       IS_VISIBLE, COMMENT, INDEX_COMMENT
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (<VERIFIED_MANIFEST_TABLE_NAMES>)
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
```

Compare index columns in sequence, uniqueness, prefix length, expression, visibility, comment, and index type; a matching name alone is insufficient. `EXPRESSION` and `IS_VISIBLE` are version-sensitive. If unavailable, classify the index fingerprint `UNVERIFIED`.

#### Table and CHECK constraints

Check `VERSION()` before querying version-sensitive metadata. `TABLE_CONSTRAINTS` provides the PRIMARY KEY, UNIQUE, FOREIGN KEY, and CHECK constraint inventory. On MySQL versions that expose `ENFORCED` (MySQL 8.0.16+), include it to establish CHECK enforcement; on earlier versions or if the column/view is unsupported, classify CHECK enforcement metadata as `UNVERIFIED` and fail closed rather than treating missing metadata as no constraints.

```sql
SELECT CONSTRAINT_SCHEMA, TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND TABLE_NAME IN (<VERIFIED_MANIFEST_TABLE_NAMES>)
ORDER BY TABLE_NAME, CONSTRAINT_TYPE, CONSTRAINT_NAME;
```

For MySQL versions where `TABLE_CONSTRAINTS.ENFORCED` is available, run this additional SELECT-only check:

```sql
SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE, ENFORCED
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND TABLE_NAME IN (<VERIFIED_MANIFEST_TABLE_NAMES>)
  AND CONSTRAINT_TYPE = 'CHECK'
ORDER BY TABLE_NAME, CONSTRAINT_NAME;
```

Inventory each CHECK clause separately where `CHECK_CONSTRAINTS` is supported. Confirm the view/required columns exist for the running MySQL version before executing; unsupported view/columns or insufficient metadata visibility mean `UNVERIFIED`, not “no CHECK constraints.”

```sql
SELECT tc.TABLE_NAME, tc.CONSTRAINT_NAME, tc.CONSTRAINT_TYPE,
       cc.CHECK_CLAUSE
FROM information_schema.TABLE_CONSTRAINTS AS tc
JOIN information_schema.CHECK_CONSTRAINTS AS cc
  ON cc.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA
 AND cc.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
WHERE tc.CONSTRAINT_SCHEMA = DATABASE()
  AND tc.TABLE_NAME IN (<VERIFIED_MANIFEST_TABLE_NAMES>)
  AND tc.CONSTRAINT_TYPE = 'CHECK'
ORDER BY tc.TABLE_NAME, tc.CONSTRAINT_NAME;
```

#### PRIMARY KEY/UNIQUE column order and foreign-key metadata

Inventory positions for every PRIMARY KEY and UNIQUE constraint with `KEY_COLUMN_USAGE`, rather than treating the constraint name as a full definition:

```sql
SELECT k.TABLE_NAME, tc.CONSTRAINT_TYPE, k.CONSTRAINT_NAME,
       k.COLUMN_NAME, k.ORDINAL_POSITION
FROM information_schema.KEY_COLUMN_USAGE AS k
JOIN information_schema.TABLE_CONSTRAINTS AS tc
  ON tc.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
 AND tc.TABLE_NAME = k.TABLE_NAME
 AND tc.CONSTRAINT_NAME = k.CONSTRAINT_NAME
WHERE k.CONSTRAINT_SCHEMA = DATABASE()
  AND k.TABLE_NAME IN (<VERIFIED_MANIFEST_TABLE_NAMES>)
  AND tc.CONSTRAINT_TYPE IN ('PRIMARY KEY', 'UNIQUE')
ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION;
```

Check FK source and referenced columns/positions for every relation entering or leaving a manifest table:

```sql
SELECT k.TABLE_NAME AS source_table, k.CONSTRAINT_NAME,
       k.COLUMN_NAME AS source_column, k.ORDINAL_POSITION AS source_position,
       k.REFERENCED_TABLE_NAME AS referenced_table,
       k.REFERENCED_COLUMN_NAME AS referenced_column,
       k.POSITION_IN_UNIQUE_CONSTRAINT
FROM information_schema.KEY_COLUMN_USAGE AS k
WHERE k.CONSTRAINT_SCHEMA = DATABASE()
  AND k.REFERENCED_TABLE_NAME IS NOT NULL
  AND (
      k.TABLE_NAME IN (<VERIFIED_MANIFEST_TABLE_NAMES>)
      OR k.REFERENCED_TABLE_NAME IN (<VERIFIED_MANIFEST_TABLE_NAMES>)
  )
ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION;
```

```sql
SELECT r.TABLE_NAME, r.CONSTRAINT_NAME, r.REFERENCED_TABLE_NAME,
       r.UPDATE_RULE, r.DELETE_RULE
FROM information_schema.REFERENTIAL_CONSTRAINTS AS r
WHERE r.CONSTRAINT_SCHEMA = DATABASE()
  AND (
      r.TABLE_NAME IN (<VERIFIED_MANIFEST_TABLE_NAMES>)
      OR r.REFERENCED_TABLE_NAME IN (<VERIFIED_MANIFEST_TABLE_NAMES>)
  )
ORDER BY r.TABLE_NAME, r.CONSTRAINT_NAME;
```

#### Partition metadata

Inspect partition definitions for every manifest table. An empty result or a row with `PARTITION_NAME IS NULL` can indicate a nonpartitioned table only when the server supports the view and the inspecting account's metadata visibility is confirmed. Otherwise classify partition state as `UNVERIFIED` and fail closed.

```sql
SELECT TABLE_NAME, PARTITION_NAME, SUBPARTITION_NAME,
       PARTITION_ORDINAL_POSITION, PARTITION_METHOD,
       SUBPARTITION_METHOD, PARTITION_EXPRESSION, SUBPARTITION_EXPRESSION
FROM information_schema.PARTITIONS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (<VERIFIED_MANIFEST_TABLE_NAMES>)
ORDER BY TABLE_NAME, PARTITION_ORDINAL_POSITION, SUBPARTITION_NAME;
```

Metadata visibility for `information_schema` can depend on server version, object type, and privileges. Confirm the account can see the full relevant schema inventory. Any unsupported view/column, query error, denied access, or unconfirmed visibility must be recorded as `UNVERIFIED` and is a fail-closed blocker; absence of returned rows alone does not prove absence of constraints or partitions.

Inventory programmable objects across the selected schema and compare them with the complete manifest object set. The definition hashes below are comparison aids only; do not include raw definitions or sensitive infrastructure details in a general report.

```sql
SELECT TRIGGER_NAME, EVENT_OBJECT_TABLE, EVENT_MANIPULATION,
       ACTION_TIMING, ACTION_ORDER, DEFINER, SQL_MODE,
       CHARACTER_SET_CLIENT, COLLATION_CONNECTION, DATABASE_COLLATION,
       SHA2(ACTION_STATEMENT, 256) AS action_definition_sha256
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA = DATABASE()
ORDER BY EVENT_OBJECT_TABLE, TRIGGER_NAME;
```

```sql
SELECT ROUTINE_NAME, SPECIFIC_NAME, ROUTINE_TYPE, DATA_TYPE, DTD_IDENTIFIER,
       IS_DETERMINISTIC, SQL_DATA_ACCESS, SECURITY_TYPE, DEFINER, SQL_MODE,
       CHARACTER_SET_CLIENT, COLLATION_CONNECTION, DATABASE_COLLATION,
       SHA2(ROUTINE_DEFINITION, 256) AS routine_definition_sha256
FROM information_schema.ROUTINES
WHERE ROUTINE_SCHEMA = DATABASE()
ORDER BY ROUTINE_TYPE, ROUTINE_NAME;
```

```sql
SELECT SPECIFIC_NAME, ROUTINE_TYPE, ORDINAL_POSITION,
       PARAMETER_MODE, PARAMETER_NAME, DATA_TYPE, DTD_IDENTIFIER,
       CHARACTER_MAXIMUM_LENGTH, CHARACTER_OCTET_LENGTH,
       NUMERIC_PRECISION, NUMERIC_SCALE, DATETIME_PRECISION,
       CHARACTER_SET_NAME, COLLATION_NAME
FROM information_schema.PARAMETERS
WHERE SPECIFIC_SCHEMA = DATABASE()
ORDER BY SPECIFIC_NAME, ORDINAL_POSITION;
```

```sql
SELECT EVENT_NAME, EVENT_TYPE, STATUS, EXECUTE_AT,
       INTERVAL_VALUE, INTERVAL_FIELD, STARTS, ENDS,
       ON_COMPLETION, TIME_ZONE, DEFINER, SQL_MODE,
       CHARACTER_SET_CLIENT, COLLATION_CONNECTION, DATABASE_COLLATION,
       SHA2(EVENT_DEFINITION, 256) AS event_definition_sha256
FROM information_schema.EVENTS
WHERE EVENT_SCHEMA = DATABASE()
ORDER BY EVENT_NAME;
```

```sql
SELECT TABLE_NAME, CHECK_OPTION, IS_UPDATABLE, SECURITY_TYPE, DEFINER,
       CHARACTER_SET_CLIENT, COLLATION_CONNECTION,
       SHA2(VIEW_DEFINITION, 256) AS view_definition_sha256
FROM information_schema.VIEWS
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME;
```

```sql
SELECT VIEW_SCHEMA, VIEW_NAME, TABLE_SCHEMA, TABLE_NAME
FROM information_schema.VIEW_TABLE_USAGE
WHERE VIEW_SCHEMA = DATABASE()
   OR TABLE_SCHEMA = DATABASE()
ORDER BY VIEW_SCHEMA, VIEW_NAME, TABLE_SCHEMA, TABLE_NAME;
```

The SHA-256 values fingerprint the visible definition text only. They do not prove semantic/runtime equivalence or that a migration ran. Text normalization, server representation, character encoding, SQL mode, security type/definer, event schedule, and visibility can affect comparison. Compare structured metadata separately; a null/unavailable definition or hash is `UNVERIFIED`. Have an authorized DBA review definitions locally when behavior matters; do not paste raw definitions, secrets, or per-row data into reports.

Metadata visibility is not proven merely because a query succeeds. An authorized DBA must confirm that the inspection account can see all required schema objects and definitions, and reconcile result sets against the manifest. Unsupported catalog views/columns, privilege omissions, query errors, or unconfirmed visibility are `UNVERIFIED` and fail closed. Do not describe metadata snapshots as complete until every manifest object and required category has been inspected successfully.

#### Migration ledger comparison

Follow this order exactly. Do not interpret expected-versus-recorded results until the duplicate-name gate is confirmed clean. These CTE examples require MySQL 8.0+; if the server is older, use a separately reviewed equivalent `SELECT`-only comparison.

1. Confirm the selected schema is the intended authorized clone, then verify the `migrations` table exists using the `information_schema.TABLES` inventory above. If missing, classify ledger availability as unknown and do not query `migrations`.
2. Verify `migrations.migration` and `migrations.batch` exist using `information_schema.COLUMNS`. If either is missing or metadata access is denied, classify the ledger as **not verified** and stop normal ledger classification.
3. Check duplicate migration names:

```sql
SELECT migration, COUNT(*) AS row_count
FROM migrations
GROUP BY migration
HAVING COUNT(*) > 1
ORDER BY migration;
```

If any rows are returned, classify the **entire ledger** as **`UNKNOWN/UNSAFE`**. Abort normal classification immediately: do not infer `RAN` or `PENDING`, do not run expected-versus-recorded or extra-name comparisons, and do not edit or repair the `migrations` table. If no rows are returned, continue.

4. After the duplicate-name query returns no rows, obtain the immutable migration manifest/artifacts for the release actually deployed to this target. Verify its release identity and completeness. If unavailable or not tied to the target, classify the ledger/schema mapping as `NOT_VERIFIABLE` and stop normal classification; do not treat the repository baseline as a substitute.

5. Record all migration names and batch values:

```sql
SELECT migration, batch
FROM migrations
ORDER BY batch, migration;
```

Compare the complete ledger to the verified target-release manifest. Batch values are evidence; do not assume batch numbers from a different environment are universal. The following query uses the 14-name repository baseline and may be run only if the verified target-release manifest is exactly that baseline; otherwise substitute the exact verified manifest in a reviewed SELECT-only query. This expected-versus-recorded comparison is allowed only after steps 1–4 pass:

```sql
WITH expected AS (
    SELECT '0001_01_01_000000_create_users_table' AS migration UNION ALL
    SELECT '0001_01_01_000001_create_cache_table' UNION ALL
    SELECT '0001_01_01_000002_create_jobs_table' UNION ALL
    SELECT '2026_11_10_174309_create_personal_access_tokens_table' UNION ALL
    SELECT '2026_11_10_180705_create_categories_table' UNION ALL
    SELECT '2026_11_10_180716_create_products_table' UNION ALL
    SELECT '2026_11_10_181938_create_carts_table' UNION ALL
    SELECT '2026_11_10_181949_create_cart_items_table' UNION ALL
    SELECT '2026_11_10_181958_create_orders_table' UNION ALL
    SELECT '2026_11_10_182006_create_order_items_table' UNION ALL
    SELECT '2026_11_14_194326_add_total_to_orders_table' UNION ALL
    SELECT '2026_11_15_162241_add_payment_verification_columns_to_orders_table' UNION ALL
    SELECT '2026_11_15_162451_add_role_to_users_table' UNION ALL
    SELECT '2026_11_15_170206_add_shipping_columns_to_orders_table'
)
SELECT e.migration,
       CASE WHEN m.migration IS NULL THEN 'PENDING' ELSE 'RAN' END AS ledger_state,
       m.batch
FROM expected AS e
LEFT JOIN migrations AS m ON m.migration = e.migration
ORDER BY e.migration;
```

6. After the duplicate gate is clean and the release manifest is verified, identify entries not in that manifest. The query below uses the 14-name repository baseline and must only be used when the target manifest matches it exactly; otherwise use the exact manifest:

```sql
WITH expected AS (
    SELECT '0001_01_01_000000_create_users_table' AS migration UNION ALL
    SELECT '0001_01_01_000001_create_cache_table' UNION ALL
    SELECT '0001_01_01_000002_create_jobs_table' UNION ALL
    SELECT '2026_11_10_174309_create_personal_access_tokens_table' UNION ALL
    SELECT '2026_11_10_180705_create_categories_table' UNION ALL
    SELECT '2026_11_10_180716_create_products_table' UNION ALL
    SELECT '2026_11_10_181938_create_carts_table' UNION ALL
    SELECT '2026_11_10_181949_create_cart_items_table' UNION ALL
    SELECT '2026_11_10_181958_create_orders_table' UNION ALL
    SELECT '2026_11_10_182006_create_order_items_table' UNION ALL
    SELECT '2026_11_14_194326_add_total_to_orders_table' UNION ALL
    SELECT '2026_11_15_162241_add_payment_verification_columns_to_orders_table' UNION ALL
    SELECT '2026_11_15_162451_add_role_to_users_table' UNION ALL
    SELECT '2026_11_15_170206_add_shipping_columns_to_orders_table'
)
SELECT m.migration, m.batch
FROM migrations AS m
LEFT JOIN expected AS e ON e.migration = m.migration
WHERE e.migration IS NULL
ORDER BY m.batch, m.migration;
```

#### Migration-to-schema `expected_objects` inventory

The object map may be built only from the immutable migration artifact/manifest of the release actually deployed to the target, and only after the duplicate-name hard gate is clean. Do not derive a historical map from current edited migration files or from the 14-name repository baseline alone. For every migration in the verified release, inventory every affected object and its full relevant definition, including each object's type and expected name:

- Base tables and views created, altered, renamed, or dropped, including all columns with data/type details, ordinal position, nullability, default, generated/auto-increment attributes, charset/collation, comments, and spatial reference metadata where supported.
- Every index with name, uniqueness, type, ordered column composition/prefix, expression, visibility, and comments where supported.
- Primary and unique constraints with every ordered key column.
- Foreign keys with source/referenced columns and positions plus `UPDATE_RULE` and `DELETE_RULE`.
- CHECK constraints, clauses, and enforcement state where supported.
- Triggers with target table, event/timing/order, SQL mode, and definition fingerprint; routines with type, characteristics, parameters and definition fingerprint; events with schedule/status/SQL mode and definition fingerprint; views with security/check options and definition fingerprint.
- For each alteration, the expected before/after state and the migration's effect; do not omit a migration simply because it alters an existing table rather than creating one.

The `expected_objects` inventory is a release-specific evidence artifact, not a partial SQL CTE. Compare it with the manifest-scoped SELECT-only metadata queries in Section 5. A snapshot is complete only after every required object and metadata category has been inspected, version support and privilege visibility are confirmed, and actual/expected inventories have been reconciled. Missing inventory entries or unverified artifact identity makes the mapping `NOT_VERIFIABLE`; unsupported metadata, query errors, or insufficient privilege makes it `UNVERIFIED`. Never claim consistency from a partial map or a successful query alone.

For the 14 migration names in Section 2, this document has no verified immutable deployment artifact/hash that proves those exact migration definitions were applied to a particular target. Therefore, the current status for **each** baseline mapping is `NOT_VERIFIABLE`:

| Repository baseline migration | Target-release object-map status |
|---|---|
| `0001_01_01_000000_create_users_table` | `NOT_VERIFIABLE` |
| `0001_01_01_000001_create_cache_table` | `NOT_VERIFIABLE` |
| `0001_01_01_000002_create_jobs_table` | `NOT_VERIFIABLE` |
| `2026_11_10_174309_create_personal_access_tokens_table` | `NOT_VERIFIABLE` |
| `2026_11_10_180705_create_categories_table` | `NOT_VERIFIABLE` |
| `2026_11_10_180716_create_products_table` | `NOT_VERIFIABLE` |
| `2026_11_10_181938_create_carts_table` | `NOT_VERIFIABLE` |
| `2026_11_10_181949_create_cart_items_table` | `NOT_VERIFIABLE` |
| `2026_11_10_181958_create_orders_table` | `NOT_VERIFIABLE` |
| `2026_11_10_182006_create_order_items_table` | `NOT_VERIFIABLE` |
| `2026_11_14_194326_add_total_to_orders_table` | `NOT_VERIFIABLE` |
| `2026_11_15_162241_add_payment_verification_columns_to_orders_table` | `NOT_VERIFIABLE` |
| `2026_11_15_162451_add_role_to_users_table` | `NOT_VERIFIABLE` |
| `2026_11_15_170206_add_shipping_columns_to_orders_table` | `NOT_VERIFIABLE` |

Use these mutually distinct comparison outcomes after the duplicate gate, release-manifest verification, and metadata visibility checks:

| Outcome | Meaning and required action |
|---|---|
| `RAN_BUT_OBJECT_MISSING` | A release-manifest object for a migration recorded as `Ran` is absent. Stop and classify ledger/schema as partial or drifted. |
| `RAN_BUT_OBJECT_DIFFERS` | The object exists but a required definition differs, including column definition, index order/uniqueness, constraint, CHECK clause/enforcement, or FK action. Stop and investigate. |
| `OBJECT_PRESENT_BUT_UNRECORDED` | An object attributable to a verified release-manifest migration exists but that migration name is absent from the clean ledger. Investigate prior/manual DDL and provenance; do not edit the ledger. |
| `ACTUAL_OBJECT_UNMAPPED` | An actual table, view, trigger, routine, parameter set, or event is not attributable to the verified manifest. Investigate provenance and stop normal classification; do not drop it. |
| `MANIFEST_OBJECT_MISSING` | A required manifest object is not present in the corresponding catalog. Stop and investigate; do not create it automatically. |
| `OBJECT_TYPE_DIFFERS` | A manifest name exists but the actual catalog type differs from the expected type, such as a view where a base table is expected. Stop and investigate. |
| `NOT_VERIFIABLE` | Release artifact/manifest, complete object map, metadata support, or privilege visibility is unavailable or incomplete. Do not infer `RAN`/`PENDING` from this evidence or claim the ledger/schema is consistent. |
| `UNVERIFIED` | A required metadata category cannot be read or compared because of server version, query failure, privilege visibility, or unavailable definition. Fail closed. |

Only a fully verified release manifest and complete map can support a normal expected-versus-recorded classification. Any object or migration from another valid release must be evaluated against that release's own manifest, not labeled foreign solely because it is absent from this repository baseline. No object is deleted, created, or rewritten as an automatic response to any classification.

### Counts and monetary anomalies

The following queries are conditional. First confirm table existence and every named column in `information_schema.COLUMNS`; if any required object is missing, skip the query and record the mismatch. If either order table is absent, skip the related row-count and data checks. Profile E stops all data-row checks against the unrecognized shape.

Run this only if both `orders` and `order_items` exist:

```sql
SELECT 'orders' AS table_name, COUNT(*) AS row_count FROM orders
UNION ALL
SELECT 'order_items' AS table_name, COUNT(*) AS row_count FROM order_items;
```

For **Profiles A–D**, run this only if both `orders.subtotal` and `orders.shipping_cost` exist with expected numeric types:

```sql
SELECT
    COUNT(*) AS order_count,
    COALESCE(SUM(subtotal IS NULL), 0) AS subtotal_null,
    COALESCE(SUM(subtotal = 0), 0) AS subtotal_zero,
    COALESCE(SUM(subtotal < 0), 0) AS subtotal_negative,
    COALESCE(SUM(shipping_cost IS NULL), 0) AS shipping_cost_null,
    COALESCE(SUM(shipping_cost = 0), 0) AS shipping_cost_zero,
    COALESCE(SUM(shipping_cost < 0), 0) AS shipping_cost_negative
FROM orders;
```

For **Profile A only**, after confirming both nominal columns exist and are numeric:

```sql
SELECT
    COUNT(*) AS order_count,
    COALESCE(SUM(total IS NULL), 0) AS total_null,
    COALESCE(SUM(total = 0), 0) AS total_zero,
    COALESCE(SUM(total < 0), 0) AS total_negative,
    COALESCE(SUM(total_amount IS NULL), 0) AS total_amount_null,
    COALESCE(SUM(total_amount = 0), 0) AS total_amount_zero,
    COALESCE(SUM(total_amount < 0), 0) AS total_amount_negative
FROM orders;
```

For **Profile B only**, and only if `total` exists with a numeric type:

```sql
SELECT COUNT(*) AS order_count,
       COALESCE(SUM(total IS NULL), 0) AS total_null,
       COALESCE(SUM(total = 0), 0) AS total_zero,
       COALESCE(SUM(total < 0), 0) AS total_negative
FROM orders;
```

For **Profile C only**, and only if `total_amount` exists with a numeric type:

```sql
SELECT COUNT(*) AS order_count,
       COALESCE(SUM(total_amount IS NULL), 0) AS total_amount_null,
       COALESCE(SUM(total_amount = 0), 0) AS total_amount_zero,
       COALESCE(SUM(total_amount < 0), 0) AS total_amount_negative
FROM orders;
```

For **Profile D**, do not run any nominal-value query. For **Profile E**, stop nominal and transaction-row queries entirely and produce a metadata-only mismatch report.

Run this order-item aggregate only if `order_items` exists and all referenced columns (`price`, `subtotal`, `quantity`, `product_id`, `sku`) exist with compatible types:

```sql
SELECT
    COUNT(*) AS item_count,
    COALESCE(SUM(price IS NULL), 0) AS price_null,
    COALESCE(SUM(price = 0), 0) AS price_zero,
    COALESCE(SUM(price < 0), 0) AS price_negative,
    COALESCE(SUM(subtotal IS NULL), 0) AS item_subtotal_null,
    COALESCE(SUM(subtotal = 0), 0) AS item_subtotal_zero,
    COALESCE(SUM(subtotal < 0), 0) AS item_subtotal_negative,
    COALESCE(SUM(quantity = 0), 0) AS zero_quantity,
    COALESCE(SUM(product_id IS NULL), 0) AS product_id_null,
    COALESCE(SUM(sku IS NULL), 0) AS sku_null
FROM order_items;
```

For **Profile A only**, after confirming both nominal columns exist:

```sql
SELECT
    COUNT(*) AS order_count,
    COALESCE(SUM(NOT (total <=> total_amount)), 0) AS total_mismatch,
    COALESCE(SUM(total IS NULL AND total_amount IS NOT NULL), 0) AS total_only_null,
    COALESCE(SUM(total IS NOT NULL AND total_amount IS NULL), 0) AS amount_only_null,
    COALESCE(SUM(total IS NULL AND total_amount IS NULL), 0) AS both_null,
    COALESCE(SUM(total = 0 AND total_amount <> 0), 0) AS total_zero_amount_nonzero,
    COALESCE(SUM(total <> 0 AND total_amount = 0), 0) AS total_nonzero_amount_zero,
    COALESCE(SUM(total = 0 AND total_amount = 0), 0) AS both_zero
FROM orders;
```

For **Profile B**, do not use the comparison query above; there is no `total_amount` column. For **Profile C**, do not use it either; there is no `total` column. Each profile may report the present column's NULL/zero/negative counts using only its corresponding query above.

The item-snapshot reconciliation below is diagnostic and may run only when `orders.id`, `orders.subtotal`, `order_items.order_id`, and `order_items.subtotal` are present and numeric/compatible:

```sql
SELECT
    COUNT(*) AS order_count,
    COALESCE(SUM(NOT (i.item_subtotal <=> o.subtotal)), 0) AS item_sum_vs_order_subtotal_mismatch,
    COALESCE(SUM(i.item_subtotal IS NULL), 0) AS orders_without_item_subtotal
FROM orders AS o
LEFT JOIN (
    SELECT order_id, ROUND(SUM(subtotal), 2) AS item_subtotal
    FROM order_items
    GROUP BY order_id
) AS i ON i.order_id = o.id;
```

For **Profile A only**, if `subtotal` and `shipping_cost` are present and compatible, this comparison is diagnostic:

```sql
SELECT
    COUNT(*) AS order_count,
    COALESCE(SUM(NOT (o.total_amount <=> ROUND(o.subtotal + o.shipping_cost, 2))), 0)
        AS total_amount_vs_subtotal_plus_shipping_mismatch,
    COALESCE(SUM(NOT (o.total <=> ROUND(o.subtotal + o.shipping_cost, 2))), 0)
        AS total_vs_subtotal_plus_shipping_mismatch
FROM orders AS o;
```

For **Profile B**, an equivalent diagnostic may reference `total` but must not mention `total_amount`; for **Profile C**, it may reference `total_amount` but must not mention `total`. For Profile D, skip it; for Profile E, stop all row checks.

Every comparison against item totals or `subtotal + shipping_cost` is diagnostic only. It is not a backfill or recalculation rule unless the data owner proves the historical business formula (including discounts, taxes, manual adjustments, refunds/credits, and shipping rules) for the affected orders and explicitly approves its use. Inspect the complete schema and external financial evidence before drawing conclusions.

### Referential integrity, status, and FK impact

All queries in this subsection require a recognized Profile A–D and must be skipped for Profile E. Independently confirm every listed table and column exists before running each query:

The orphan summary requires `orders.user_id`, `orders.verified_by`, `order_items.order_id`, and the referenced `users.id`, `orders.id`, and `products.id` columns. If any are missing, report that schema mismatch instead of running this query:

```sql
SELECT
    (SELECT COUNT(*) FROM orders AS o
     LEFT JOIN users AS u ON u.id = o.user_id
     WHERE u.id IS NULL) AS orders_without_user,
    (SELECT COUNT(*) FROM order_items AS i
     LEFT JOIN orders AS o ON o.id = i.order_id
     WHERE o.id IS NULL) AS items_without_order,
    (SELECT COUNT(*) FROM order_items AS i
     LEFT JOIN products AS p ON p.id = i.product_id
     WHERE i.product_id IS NOT NULL AND p.id IS NULL) AS items_with_orphan_product,
    (SELECT COUNT(*) FROM orders AS o
     LEFT JOIN users AS u ON u.id = o.verified_by
     WHERE o.verified_by IS NOT NULL AND u.id IS NULL) AS orders_with_orphan_verifier;
```

The nullable-product summary requires `order_items.product_id`:

```sql
SELECT
    COUNT(*) AS item_count,
    COALESCE(SUM(product_id IS NULL), 0) AS intentionally_nullable_product_id,
    COALESCE(SUM(product_id IS NOT NULL), 0) AS nonnull_product_references
FROM order_items;
```

Order-status distribution requires `orders.status`:

```sql
SELECT status, COUNT(*) AS row_count
FROM orders
GROUP BY status
ORDER BY status;
```

Payment-status distribution requires `orders.payment_status`:

```sql
SELECT payment_status, COUNT(*) AS row_count
FROM orders
GROUP BY payment_status
ORDER BY payment_status;
```

Payment-method distribution requires `orders.payment_method`:

```sql
SELECT payment_method, COUNT(*) AS row_count
FROM orders
GROUP BY payment_method
ORDER BY payment_method;
```

Shipping consistency checks require `orders.status`, `shipped_at`, `shipping_courier`, `tracking_number`, and `delivered_at`:

```sql
SELECT
    COALESCE(SUM(status = 'shipped' AND
        (shipped_at IS NULL OR shipping_courier IS NULL OR tracking_number IS NULL)), 0)
        AS shipped_without_shipping_details,
    COALESCE(SUM(status = 'delivered' AND delivered_at IS NULL), 0)
        AS delivered_without_timestamp
FROM orders;
```

The user/verifier aggregate requires `orders.user_id` and `orders.verified_by`:

```sql
SELECT
    COUNT(*) AS orders_count,
    COUNT(DISTINCT user_id) AS users_with_orders,
    COUNT(DISTINCT verified_by) AS referenced_verifiers
FROM orders;
```

The product aggregate requires `order_items.product_id`:

```sql
SELECT
    COUNT(*) AS order_item_rows,
    COUNT(DISTINCT product_id) AS referenced_products
FROM order_items
WHERE product_id IS NOT NULL;
```

Known source statuses are order `pending`, `processing`, `shipped`, `delivered`, `cancelled`; payment `unpaid`, `paid`, `rejected`; payment methods `bank_transfer`, `e_wallet`, `cod`. Any other values are to be counted and classified, not silently mapped. These statements deliberately do not return user IDs, order IDs, customer data, or monetary row values.

## 6. Data Classification and Backfill Rules

Use exact decimal comparison at scale 2 (integer cents or `DECIMAL` arithmetic), never PHP floating-point comparison. Keep a restricted before-image/backup for every approved data write. The default action for any unclassified row is **stop and request human resolution**.

**Historical-transaction protection:** there is no automatic backfill merely because one nominal column is non-NULL. Zero is a value, not NULL, and must never be treated as an empty placeholder by default. Negative values are not automatically corrected or clamped. A disagreement between `total` and `total_amount` requires authoritative financial evidence for that transaction. Item and shipping arithmetic remains diagnostic until the applicable historical business rules are proven. No historical transaction may be deleted, overwritten, or recalculated without explicit written approval from the data owner and a documented evidence-based decision.

| Data group | Permitted action |
|---|---|
| `total` and `total_amount` both non-NULL, equal to 2 decimals, nonnegative; item subtotal and independently verified business calculation agree | No nominal backfill is needed. Record aggregate pass counts only. |
| One total column NULL and the other populated | No automatic backfill. A candidate for a separately approved repair only after authoritative financial evidence proves the populated value for that transaction and the historical rule is established. Non-NULL presence alone is insufficient. |
| One value is zero and the other is nonzero | Manual review. Zero may be valid, an old default, a free order, or a stale value; do not classify zero as NULL. |
| Both totals differ, including nonzero differences | Manual review using authoritative financial evidence. Do not choose either column or overwrite either value automatically. |
| Both totals NULL/zero, a negative total, or nominal inconsistent with items/shipping | Manual review. Do not treat zero as NULL, clamp/correct negatives, recalculate old transactions, or synthesize missing amounts from current code rules. |
| `orders.subtotal` differs from summed item snapshots | Manual review. Determine whether historical discounts, tax, shipping, adjustments, or data repair explains the difference before deciding. |
| `order_items.product_id` NULL with intact name/SKU/price/subtotal snapshot | Preserve as-is; it is allowed and is not an orphan. Do not guess/reassign a product. |
| Non-NULL product ID is orphaned, order item has no order, or order has no user | Stop. Resolve only from trusted source records approved by the data owner; do not delete the child/order or invent a parent. |
| Unknown order/payment/payment-method/shipping status | Stop for an explicit mapping and owner approval; preserve the original value until a reviewed mapping is applied. |
| Existing `verified_by` points to a user | Preserve. `SET NULL` affects only future verifier deletion; do not null existing references as cleanup. |

Schema-only adjustments that do not alter transaction values (for example adding the approved status index or evaluating the `total` default) may be automated only after schema fingerprint and dependency checks pass; a default change still requires confirming every writer's behavior. If any data repair is proposed, separate it from structural DDL, produce a dry-run aggregate report, obtain explicit written approval, then rehearse bounded, restartable steps on staging first. Never delete or recalculate historical transactions as a side effect of schema reconciliation.

## 7. Migration Design

No P0-B migration is created in this planning phase. The implementation design should:

1. **Keep historical migration files and the `migrations` table untouched.** Existing databases already record the 14 historical names as `Ran`; source edits from P0-A are not replayed.
2. Add one or more **new forward-only** migrations only after review. Split schema expansion, approved data backfill, and any final tightening into separate steps if that improves recovery. Never drop `total` in P0-B.
3. Run a deployment preflight before `artisan migrate`. It must compare the exact migration ledger and schema fingerprint because an older pending migration may run before a new P0-B migration is reached.
4. Classify explicit states: clean P0-A schema (no-op/verification), the known existing fingerprint, and any specifically tested variants. If the state is partial, unknown, or outside the allow-list, throw a clear error before the first DDL.
5. Inspect columns/defaults/nullability, complete ordered index definitions/unique flags, and FK columns plus `UPDATE_RULE`/`DELETE_RULE` from MySQL metadata. Equivalent constraints with different names should not be churned solely for naming.
6. Evaluate each candidate schema change independently using the change matrix below. Do not combine the status-index, default, nominal-column, or nullability decisions into one unconditional migration.
7. For Profile B, any approved `total_amount` addition must be an expand phase that adds the column nullable. Backfill, if later approved, is a separate data operation; nullability tightening is a separate later schema change. Profiles C and D are not automatically normalized: require an explicitly designed, reviewed path that preserves compatibility, otherwise stop.
8. Keep `total` and `total_amount` as separate compatibility columns during this phase. A single approved write path must keep them equal for new writes, but do not backfill/overwrite historical conflicts automatically.
9. Keep approved FK actions: `orders.user_id RESTRICT`; `orders.verified_by SET NULL`; `order_items.product_id NULL + SET NULL`; `order_items.order_id CASCADE`. FK changes must be forward DDL; they do not justify deleting, reparenting, or nulling existing transaction rows.
10. Use explicit preconditions and observable errors, no broad catch-and-continue or silent fallback. A migration row is recorded only after `up()` completes; because MySQL DDL may commit independently, a missing ledger row does not prove that no DDL occurred.

**Partial-ledger constraint:** if an older migration is pending on an existing database, a new later migration cannot protect the database before that old migration runs. The gate must stop ordinary migration execution for that state and require a separately reviewed recovery procedure. Do not solve it by editing history or inserting rows into `migrations`.

### Independent schema-change decision matrix

Each item below is a separate decision and deployment unit. A successful outcome for one does not authorize another.

| Candidate change | Preconditions | Expected impact | Required staging tests | Abort criteria |
|---|---|---|---|---|
| Add `orders_status_index` | `orders.status` exists with the approved type; target profile is recognized; complete index inventory confirms there is no equivalent `(status)` index and no conflicting index name/definition; supported DDL/lock plan is approved. | Adds an index; no intended transaction-value change, but consumes storage and can lock/affect writes while building. | Verify before/after ordered index metadata and uniqueness; exercise representative status queries/`EXPLAIN`; measure lock and build behavior on representative data; verify rerun/recovery recognizes an already-present equivalent index without duplicating it. | Unknown index with same name, ambiguous equivalent index, unsupported/unsafe online DDL, unapproved lock window, or any schema mismatch. |
| Change default of `orders.total` | Profile A or B with `total` definition known; inventory every application, API, job, import, admin, and external writer; prove inserts either supply `total` or intentionally depend on the current default; data owner approves the desired behavior. | Does not rewrite existing rows. It changes behavior for future inserts that omit the column; removing `0.00` may make such inserts fail, so it is not assumed safe. | On clone, exercise every known writer with omitted and explicit `total`; assert intended success/failure and equality behavior for new orders; inspect external integration contracts; verify existing row values unchanged. | Any unknown writer, reliance on implicit zero, missing consumer inventory, or unapproved behavioral change. Keep the existing default until resolved. |
| Add `orders.total_amount` | Profile B only; recognized baseline and `total` numeric definition; exact release/consumer inventory; a separate approved compatibility decision for future writes. Do not use this step to choose historical values. | Nullable schema expansion; no existing nominal is copied and no transaction value is changed. New application code must not assume historical values were populated. | Add on a representative populated clone; verify nullability/default/index metadata and old readers/writers; verify no automatic backfill occurs; test rollback/failure state on staging. | Profile E, unknown ledger/schema, incompatible column type, unknown dependent writer/reader, or a proposed NOT NULL/no-default addition to populated data. Profile C/D require a separate design, not this change. |
| Tighten nullability after any separately approved backfill | Backfill has separate written data-owner approval and evidence; unresolved cases are zero; preflight proves zero NULLs; all writers always supply the column; expected schema and ledger remain recognized. | Enforces future non-NULL writes and validates all existing rows; may scan/lock/rebuild depending on MySQL version and table size. No historical value may be synthesized to make the constraint pass. | Verify zero-NULL counts before and after; test every writer and invalid insert; measure DDL lock/time; inject failure and inspect partial state; verify nominal audit totals and row counts remain unchanged. | Any NULL/unresolved row, writer omission, conflict, failed data check, unapproved formula, capacity/lock concern, or partial schema. Abort rather than fill, delete, or recalculate rows. |

No P0-B design may infer a safe default, derive totals from items/shipping, or copy one nominal column into another merely to satisfy a constraint. Foreign-key changes, if a future fingerprint finds drift, require their own orphan preflight and independent approval; the matrix above does not authorize FK DDL.

## 8. Backup and Restore Strategy

Before any future P0-B write:

1. Obtain data-owner and operator approval, define maintenance window, RPO/RTO, access list, retention, and abort authority.
2. Quiesce order/payment writes or use an explicitly approved consistency mechanism so rows, totals, migration ledger, and schema fingerprint represent one point in time. Record aggregate preflight counts and schema metadata.
3. Create a complete encrypted snapshot with a method appropriate to the exact MySQL version and storage engine. Include schema, data, constraints, indexes, triggers/routines/events if present, and required binlogs/PITR metadata. Do not treat the repository SQL backup as verified or usable.
4. Verify artifact integrity (size/checksum, completion logs, expected tables) without exposing row contents. Store it in access-controlled storage separate from the application repository.
5. Restore the snapshot into an isolated staging instance with matching MySQL major/minor version, SQL mode, collation, and relevant configuration. Verify table counts and aggregate checks only; do not publish personal data.
6. Test the actual restore procedure, not merely backup file existence. Record who validated it and the restore time.
7. Preserve a pre-change snapshot and, where available and approved, binlogs for point-in-time recovery. Keep the write freeze in place until post-migration checks pass or a recovery decision is made.

The existing tracked SQL backup is out of scope: do not open, replace, delete, or use it for restore in this phase. A backup restore to active after new transactions have been accepted can discard those transactions; any active recovery needs an approved reconciliation/PITR plan.

## 9. Failure and Recovery Matrix

| Failure | Expected safe response | Recovery decision |
|---|---|---|
| Ledger/schema mismatch or unknown object before DDL | Preflight aborts with the mismatch list; no writes or DDL | Capture metadata on staging, obtain owner review, add an explicitly tested variant or keep blocked. |
| Integrity preflight finds monetary conflicts, negative values, orphan rows, or unknown statuses | Stop before data changes; emit aggregate counts only | Data owner supplies authoritative evidence and written mapping. No automatic delete, reparent, nulling, or nominal overwrite. |
| DDL fails before any schema change | Migration may remain pending | Verify with a new schema fingerprint and DB logs; retry only if state is unchanged and target/profile remains recognized. |
| DDL partly succeeds but migration is not recorded `Ran` | Assume partial schema is possible; MySQL DDL implicit commits mean transaction rollback is not guaranteed | Freeze writes, inspect exact intermediate shape, compare with pre-change fingerprint, then resume a documented idempotent step or restore staging. Never blindly rerun/down. |
| FK creation/replacement fails | Do not leave an unexplained open integrity window | Check orphan counts and actual existing FK action/index. Restore the approved constraint state in staging before retry; abort active deployment if invariant cannot be proved. |
| Backfill batch stops mid-run | Keep writes frozen; use deterministic predicates/checkpoints and count completed vs remaining rows | Resume only if operation is idempotent and per-row source value remains unchanged; otherwise restore or manually reconcile from before-image. |
| Post-migration counts or invariants differ | Stop release and block writes if needed | Compare aggregate before/after, inspect restricted staging evidence, then choose a forward fix or approved restore/PITR. |
| Restore is needed after new orders were written | Snapshot restore can lose post-snapshot transactions | Quiesce, restore to a separate instance first, reconcile/replay approved binlogs or transactions, and obtain owner approval before switching traffic. |
| `migrate:rollback` appears to be the quickest recovery | Do not assume it reverses data or DDL | Standard `down()` may drop `total_amount`, discard new values, or fail on a partial schema. Prefer a reviewed forward repair; use restore/PITR only under approved recovery procedure. |

Migration implementation must account for implicit DDL commits, lock time, and version-specific online DDL. A Laravel migration transaction is not proof that MySQL schema changes are atomic.

## 10. Staging Test Scenarios

All scenarios run only on disposable/staging clones, never on an active team database:

1. **Clean:** empty disposable database, full P0-A migration chain succeeds; P0-B migration recognizes target and makes no redundant changes.
2. **Existing normal:** clone of the last known existing fingerprint (14 historical migrations `Ran`, `total` default `0.00`, missing standalone status index); verify preflight classification and expected forward schema-only changes.
3. **Existing consistent values:** synthetic/anonymized orders where both totals agree and item/shipping aggregates reconcile; verify no historical nominal is rewritten.
4. **Existing conflicts:** mismatch, `NULL`, zero-vs-positive, both zero, negative values, item subtotal mismatch, and unknown discount/tax history; verify migration aborts before any value mutation and reports counts only.
5. **FK integrity:** null and non-null `product_id`, orphaned product/order/user/verifier fixtures where representable; verify expected `SET NULL`, `RESTRICT`, and `CASCADE` semantics without deleting any active transaction.
6. **Status coverage:** supported and unknown order/payment/payment-method values; verify unknown states are preserved and stop any automatic mapping.
7. **Partial ledger / partial schema:** one old migration missing from ledger while its table exists; one `Ran` row with missing column; columns present with different nullability/default; named constraints differing but semantically equivalent. Expected result is a precise classification and fail-closed behavior unless a specific variant was approved.
8. **DDL partial failure:** in disposable staging, inject failure after a documented DDL step; confirm migration ledger remains truthful, the schema fingerprint identifies the intermediate state, and recovery resumes or aborts without dropping transaction data.
9. **Concurrency/availability:** rehearse write quiescence, lock duration, timeout, backup restore, and service recovery on a dataset representative of production size.
10. **Regression:** checkout, order history/detail, dashboard/report, payment metadata, cancel, shipment, and item snapshot reads against the resulting schema. Assert that `total` and `total_amount` are equal for newly created orders; no regression test should rewrite historical values.

Do not report a scenario as passed until it has actually been run and its output reviewed. This planning phase ran none of these tests.

## 11. Deployment Approval Checklist

- [ ] Data owner approves the target database and confirms this is not a disposable/production mismatch.
- [ ] Operator verifies exact MySQL version, SQL mode, engine, schema, migration ledger, and application release.
- [ ] Immutable release manifest/artifact identity and complete migration-to-object map are verified for the target; the metadata catalog inventory matches that manifest with no unresolved unmapped, missing, or type-mismatched objects.
- [ ] Target server/schema identity, metadata privileges, version support, and visibility for every required catalog and definition are confirmed; no required category remains `NOT_VERIFIABLE` or `UNVERIFIED`.
- [ ] Read-only preflight completed; aggregates and anomalies reviewed without personal data.
- [ ] Every `total`/`total_amount` conflict, null, zero, and negative cohort has a documented disposition; no unresolved cohort remains for any planned backfill.
- [ ] Order/item/user/product/verifier orphan counts are zero or have an approved, evidence-backed repair plan.
- [ ] Unknown payment/shipping states are mapped by an authorized business owner or explicitly preserved.
- [ ] Full backup/snapshot verified and restored successfully to isolated staging; PITR/binlog plan confirmed.
- [ ] Staging migration completed on a representative clone; before/after counts and fingerprint reviewed.
- [ ] DDL lock/downtime and write freeze approved; rollback/restore authority and abort criteria named.
- [ ] Partial-failure recovery rehearsed; no reliance on automatic `down()` for data restoration.
- [ ] API compatibility of retaining both total fields and all existing FK behavior reviewed.
- [ ] Explicit approval is recorded before any active migration or SQL data change.

## 12. Risks and Open Questions

- Does each team member have the same schema and migration ledger? This has not been established.
- Does the active table still have the prior observed `total` default and missing status index?
- Which historical orders have mismatched/null/zero/negative totals, and which authoritative evidence resolves each?
- Did any past orders include discounts, taxes, shipping charges, refunds, credits, or manual adjustments outside current code?
- Are external clients reading `total` from order JSON or writing orders through an undocumented integration?
- What data-retention/privacy policy applies when an account is requested for deletion, given `orders.user_id RESTRICT`?
- Are there triggers, views, stored procedures, scheduled jobs, or BI queries not represented in repository source?
- Is the active backup artifact complete, encrypted, classified, and restorable? It was not opened or validated in this phase.
- What MySQL version, SQL mode, volume, write throughput, maintenance window, and lock budget apply to deployment?
- Should removal of the old `total` default be required in P0-B, or accepted temporarily for compatibility? No such decision is made here.

Primary risks are financial misstatement from choosing a total without evidence; accidental history deletion through FK/rollback behavior; incompatible ledger/schema combinations; lock/downtime; partial DDL; and loss of post-backup transactions during restore.

## 13. Implementation Readiness

**Status: NOT READY for active-database implementation.**

The plan defines a safe investigation and staging path, but actual ledger/schema/data state is intentionally unverified here. Required blockers before implementation:

1. Human approval of this plan and the open financial/retention/default decisions.
2. An authorized, read-only inventory of each target database (ledger and schema fingerprint), with no assumption that one team member’s database represents all others.
3. Owner-approved backup and a verified staging restore.
4. Completed SELECT-only preflight with every anomaly classified.
5. Reviewed forward-only migration design for each exact recognized schema state, including abort behavior for partial or unknown states.
6. Successful staging rehearsals, including injected partial DDL failure and recovery.
7. Separate written deployment approval for any active database change.

Until those gates are met, do not create or run a P0-B migration, alter historical migration files, edit the `migrations` ledger, run SQL mutations, restore/replace backups, or connect to the active database as part of this plan.

## Final Review — Remaining Gaps Closed

### Duplicate migration hard gate

The ledger procedure now requires this exact sequence: confirm the selected schema and `migrations` table exist; verify the `migration` and `batch` columns; run the duplicate-name query; only if it returns zero rows, inspect all recorded names/batches and compare expected, pending, extra, and schema-object state. Any duplicate makes the **entire ledger `UNKNOWN/UNSAFE`**: abort and do not infer `RAN` or `PENDING`. The procedure never edits or repairs `migrations`.

### Consumer inventory classification

Consumers are divided into `FOUND_IN_REPOSITORY`, `NOT_FOUND_IN_REPOSITORY`, and `NOT_VERIFIABLE_EXTERNALLY` across models/controllers/services/API resources/JSON, jobs/queues/events/listeners/scheduled tasks, seeders/factories/test fixtures, admin/dashboard/reports/export/import, Blade/JavaScript, external API clients/mobile, BI/operational scripts, and third-party integrations. “Not found” is limited to repository scope searched; it does not mean external consumers do not exist.

### Status kelengkapan preflight

The plan specifies manifest-driven `SELECT`-only checks for target identity; tables/views and object types; full column attributes; ordered index attributes; PRIMARY KEY/UNIQUE key-column positions; CHECK clauses/enforcement; FK columns, positions, and actions for edges entering/leaving manifest tables; partitions for every manifest table; triggers; routines and parameters; events; view definitions/dependencies; MySQL version/SQL mode; and storage/charset/collation. The manifest-derived object list, not a static repository table list, defines the expected scope. Actual catalog objects are also inventoried to identify unmapped objects.

Version-sensitive catalogs/columns, privilege visibility, definition availability, and target identity must be confirmed first. Unsupported metadata, query errors, insufficient privileges, or unconfirmed visibility are `UNVERIFIED` and fail closed; an empty metadata result alone is not proof of absence. Hashes are only fingerprints of visible definition text and do not establish semantic equivalence, provenance, or that a migration ran. No snapshot may be called complete until all manifest objects and categories have been inspected and reconciled. Row-level nominal checks remain gated by schema profile and required columns; results must not expose personal data or per-row transaction amounts. This is a **documented procedure only**: no SQL was run, no active/staging database was accessed, and metadata/results remain unverified.

### Migration-to-schema map and release baseline

The 14 migration names are explicitly the repository baseline, not a universal target-release manifest. A target must be compared with its verified release manifest and immutable migration artifacts. The current document cannot establish that artifact identity, so each of the 14 baseline migration-to-schema mappings is explicitly `NOT_VERIFIABLE`; it does not claim schema/ledger consistency based on a partial object map. The inventory specification covers all affected object types, full column/index definitions, ordered primary/unique keys, FK columns/actions, CHECK constraints, partitions, and trigger/routine/parameter/event/view metadata and definition fingerprints. The outcomes `RAN_BUT_OBJECT_MISSING`, `RAN_BUT_OBJECT_DIFFERS`, `OBJECT_PRESENT_BUT_UNRECORDED`, `ACTUAL_OBJECT_UNMAPPED`, `MANIFEST_OBJECT_MISSING`, `OBJECT_TYPE_DIFFERS`, `NOT_VERIFIABLE`, and `UNVERIFIED` are distinct and fail closed.

### Duplicate migration hard gate

The required sequence remains: confirm `migrations` table, validate required columns, detect duplicate names, then—only with no duplicates—verify the target release manifest and compare all names/batches and schema objects. Any duplicate makes the entire ledger `UNKNOWN/UNSAFE`; abort before expected-vs-recorded classification and do not infer `RAN` or `PENDING`.

### Keputusan dan perlindungan yang dipertahankan

- `total_amount` remains the recommended canonical nominal; `total` remains a temporary compatibility alias.
- No automatic backfill, recalculation, deletion, or overwrite of historical transactions. Any nominal conflict requires financial evidence and written data-owner approval.
- Existing databases use a new reviewed and approved forward-only migration; historical migrations are not changed for existing-database reconciliation.
- Historical migration repair may only be considered for clean installation on a disposable database after separate approval. Clean-install approval does not authorize an existing/active database change.
- No P0-B migration was created or run in this documentation review.

### Keputusan manusia yang masih diperlukan

- Verify each target database's ledger/schema and decide how to handle any extra, pending, duplicate, or `Ran`-but-missing-object states; the exact deployed migration artifact/object map must be established.
- Confirm external application consumers and writers, including any use of the current `total` default or JSON field compatibility.
- Approve evidence-based dispositions for historical nominal conflicts and resolve policy questions for account/order retention, FK behavior, and whether/when to change the `total` default.
- Approve the backup/restore procedure, maintenance window, lock/downtime budget, abort authority, and any later deployment separately.

### Implementation readiness

**Status: NOT READY FOR IMPLEMENTATION.** The current ledger, target release manifest/artifacts, complete schema fingerprints, data integrity, external consumers, backup restoration, metadata visibility, and staging scenarios have not been verified. This final review changed documentation only; no source, migration, configuration, `.env`, SQL backup, database, or member work was changed. Do not proceed to implementation until the Lead Developer and relevant data/application owners explicitly approve the next scope.
