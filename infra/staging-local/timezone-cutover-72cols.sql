-- SIFORA P8B.4 Historical Timezone Cutover Manifest (72 columns across 19 non-empty tables)
-- NON-IDEMPOTENT transformation: (col AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta'
-- Must be executed AT MOST ONCE inside an atomic fail-closed transaction.
-- Caller MUST bind target database explicitly before running:
--   psql -v ON_ERROR_STOP=1 -v target_db=<db_name> -f infra/staging-local/timezone-cutover-72cols.sql

\set ON_ERROR_STOP on
SELECT set_config('sifora.cutover_target_db', :'target_db', false);

BEGIN;

SET LOCAL TIME ZONE 'Asia/Jakarta';

-- 1. Pre-flight verification, advisory concurrency lock, and single-execution gate
DO $$
DECLARE
    v_target_db text := NULLIF(current_setting('sifora.cutover_target_db', true), '');
    v_actual_db text := current_database();
    v_port integer := current_setting('port')::integer;
    v_tz text := current_setting('TIMEZONE');
    v_public_tables integer;
    v_migrations integer;
    v_empty_tbl text;
    v_empty_cnt bigint;
    v_rec record;
    v_expected_targets text[] := ARRAY[
        'activity_logs.created_at',
        'booking_approvals.assigned_at',
        'booking_approvals.deadline_at',
        'booking_approvals.decided_at',
        'booking_approvals.last_reminded_at',
        'booking_approvals.escalated_at',
        'booking_approvals.created_at',
        'booking_approvals.updated_at',
        'booking_documents.created_at',
        'booking_documents.updated_at',
        'booking_sessions.start_at',
        'booking_sessions.end_at',
        'booking_sessions.created_at',
        'booking_sessions.updated_at',
        'booking_status_histories.created_at',
        'bookings.start_at',
        'bookings.end_at',
        'bookings.submitted_at',
        'bookings.payment_due_at',
        'bookings.approved_at',
        'bookings.cancelled_at',
        'bookings.created_at',
        'bookings.updated_at',
        'facilities.created_at',
        'facilities.updated_at',
        'facility_blocks.start_at',
        'facility_blocks.end_at',
        'facility_blocks.created_at',
        'facility_blocks.updated_at',
        'facility_blocks.released_at',
        'facility_categories.created_at',
        'facility_categories.updated_at',
        'facility_daily_rates.approved_at',
        'facility_daily_rates.created_at',
        'facility_daily_rates.updated_at',
        'generated_documents.generated_at',
        'generated_documents.revoked_at',
        'generated_documents.created_at',
        'generated_documents.updated_at',
        'guest_applicants.created_at',
        'guest_applicants.updated_at',
        'guest_applicants.email_verified_at',
        'guest_applicants.email_verification_expires_at',
        'guest_applicants.tracking_expires_at',
        'maintenance_status_histories.created_at',
        'maintenance_tasks.handover_start_at',
        'maintenance_tasks.handover_end_at',
        'maintenance_tasks.scheduled_start_at',
        'maintenance_tasks.scheduled_end_at',
        'maintenance_tasks.verified_at',
        'maintenance_tasks.created_at',
        'maintenance_tasks.updated_at',
        'organization_positions.revoked_at',
        'organization_positions.created_at',
        'organization_positions.updated_at',
        'payment_webhook_events.received_at',
        'payment_webhook_events.processed_at',
        'payments.expires_at',
        'payments.paid_at',
        'payments.last_notified_at',
        'payments.created_at',
        'payments.updated_at',
        'rental_invoices.issued_at',
        'rental_invoices.due_at',
        'rental_invoices.paid_at',
        'rental_invoices.email_sent_at',
        'rental_invoices.voided_at',
        'rental_invoices.created_at',
        'rental_invoices.updated_at',
        'users.email_verified_at',
        'users.created_at',
        'users.updated_at'
    ];
    v_col text;
    v_col_type text;
    v_row_count bigint;
    v_ep_booking_start bigint;
    v_ep_booking_due bigint;
    v_ep_booking_approved bigint;
    v_ep_payment_paid bigint;
    v_ep_maint_start bigint;
    v_ep_doc_gen bigint;
    v_ep_user_bau bigint;
    v_ep_cat bigint;
    v_ep_pos bigint;
    v_failed_at text;
    v_role_created text;
    v_midtrans_settle text;
BEGIN
    -- Serialize concurrent attempts at transaction level before checking marker/epochs
    PERFORM pg_advisory_xact_lock(hashtext('sifora:cutover:P8B4-ASIA-JAKARTA-20261125'));

    IF v_target_db IS NULL THEN
        RAISE EXCEPTION 'FAIL-CLOSED: sifora.cutover_target_db tidak ditetapkan.';
    END IF;
    IF v_actual_db IS DISTINCT FROM v_target_db THEN
        RAISE EXCEPTION 'FAIL-CLOSED: Database aktual (%) tidak cocok dengan target_db (%).', v_actual_db, v_target_db;
    END IF;
    IF v_port IS DISTINCT FROM 5432 THEN
        RAISE EXCEPTION 'FAIL-CLOSED: Port PostgreSQL tidak sesuai (%).', v_port;
    END IF;
    IF v_tz IS DISTINCT FROM 'Asia/Jakarta' THEN
        RAISE EXCEPTION 'FAIL-CLOSED: Timezone sesi PostgreSQL bukan Asia/Jakarta (%).', v_tz;
    END IF;

    -- Marker check in dedicated schema cutover_audit (outside public schema)
    IF to_regclass('cutover_audit.applied_cutovers') IS NOT NULL THEN
        IF EXISTS (SELECT 1 FROM cutover_audit.applied_cutovers WHERE cutover_key = 'P8B4-ASIA-JAKARTA-20261125') THEN
            RAISE EXCEPTION 'FAIL-CLOSED: Marker P8B4-ASIA-JAKARTA-20261125 sudah tercatat; eksekusi ulang ditolak.';
        END IF;
    END IF;

    -- Schema identity check
    SELECT count(*) INTO v_public_tables FROM pg_tables WHERE schemaname = 'public';
    IF v_public_tables IS DISTINCT FROM 49 THEN
        RAISE EXCEPTION 'FAIL-CLOSED: Jumlah tabel public (%) != 49.', v_public_tables;
    END IF;
    SELECT count(*) INTO v_migrations FROM migrations;
    IF v_migrations IS DISTINCT FROM 33 THEN
        RAISE EXCEPTION 'FAIL-CLOSED: Jumlah migrations (%) != 33.', v_migrations;
    END IF;

    -- Verify all 72 target columns exist and are timestamp with time zone (zero naive, zero date, zero fake)
    IF array_length(v_expected_targets, 1) IS DISTINCT FROM 72 THEN
        RAISE EXCEPTION 'FAIL-CLOSED: Daftar target tidak berjumlah 72.';
    END IF;
    FOREACH v_col IN ARRAY v_expected_targets LOOP
        SELECT data_type INTO v_col_type
        FROM information_schema.columns
        WHERE table_schema = 'public'
          AND table_name = split_part(v_col, '.', 1)
          AND column_name = split_part(v_col, '.', 2);
        IF v_col_type IS DISTINCT FROM 'timestamp with time zone' THEN
            RAISE EXCEPTION 'FAIL-CLOSED: Kolom % bertipe (%) bukan timestamp with time zone.', v_col, COALESCE(v_col_type, 'MISSING');
        END IF;
    END LOOP;

    -- Verify the 17 remaining timestamptz tables remain empty (0 rows)
    FOR v_empty_tbl IN
        SELECT unnest(ARRAY[
            'approval_workflow_steps', 'approval_workflows', 'booking_dispositions',
            'digital_signatures', 'external_profiles', 'facility_images',
            'maintenance_findings', 'maintenance_report_photos', 'maintenance_reports',
            'maintenance_shift_histories', 'maintenance_shifts', 'maintenance_staff',
            'maintenance_task_assignments', 'organization_mandates', 'organization_members',
            'organization_terms', 'organizations'
        ])
    LOOP
        EXECUTE format('SELECT count(*) FROM public.%I', v_empty_tbl) INTO v_empty_cnt;
        IF v_empty_cnt <> 0 THEN
            RAISE EXCEPTION 'FAIL-CLOSED: Tabel % seharusnya kosong tetapi berisi % baris.', v_empty_tbl, v_empty_cnt;
        END IF;
    END LOOP;

    -- Verify exact source row counts on all 19 targeted non-empty tables
    FOR v_rec IN SELECT * FROM (VALUES
        ('activity_logs', 8::bigint),
        ('booking_approvals', 2::bigint),
        ('booking_documents', 2::bigint),
        ('booking_sessions', 1::bigint),
        ('booking_status_histories', 4::bigint),
        ('bookings', 1::bigint),
        ('facilities', 1::bigint),
        ('facility_blocks', 2::bigint),
        ('facility_categories', 1::bigint),
        ('facility_daily_rates', 1::bigint),
        ('generated_documents', 1::bigint),
        ('guest_applicants', 1::bigint),
        ('maintenance_status_histories', 1::bigint),
        ('maintenance_tasks', 1::bigint),
        ('organization_positions', 1::bigint),
        ('payment_webhook_events', 1::bigint),
        ('payments', 1::bigint),
        ('rental_invoices', 1::bigint),
        ('users', 2::bigint)
    ) AS expected(tbl, cnt) LOOP
        EXECUTE format('SELECT count(*) FROM public.%I', v_rec.tbl) INTO v_row_count;
        IF v_row_count IS DISTINCT FROM v_rec.cnt THEN
            RAISE EXCEPTION 'FAIL-CLOSED: Jumlah baris % adalah %, diharapkan %.', v_rec.tbl, v_row_count, v_rec.cnt;
        END IF;
    END LOOP;

    -- Verify pre-correction reference Unix epochs and excluded values
    SELECT EXTRACT(EPOCH FROM start_at)::bigint,
           EXTRACT(EPOCH FROM payment_due_at)::bigint,
           EXTRACT(EPOCH FROM approved_at)::bigint
      INTO v_ep_booking_start, v_ep_booking_due, v_ep_booking_approved
      FROM bookings WHERE booking_code = 'EXT-20261124-B3PJXJ';
    SELECT EXTRACT(EPOCH FROM paid_at)::bigint
      INTO v_ep_payment_paid
      FROM payments WHERE order_id = 'PAY-EXT-20261124-B3PJXJ-ZPAXGP';
    SELECT EXTRACT(EPOCH FROM scheduled_start_at)::bigint
      INTO v_ep_maint_start
      FROM maintenance_tasks LIMIT 1;
    SELECT EXTRACT(EPOCH FROM generated_at)::bigint
      INTO v_ep_doc_gen
      FROM generated_documents LIMIT 1;
    SELECT EXTRACT(EPOCH FROM created_at)::bigint
      INTO v_ep_user_bau
      FROM users WHERE login_id = 'stage6b2p_bau';
    SELECT EXTRACT(EPOCH FROM created_at)::bigint
      INTO v_ep_cat
      FROM facility_categories LIMIT 1;
    SELECT EXTRACT(EPOCH FROM created_at)::bigint
      INTO v_ep_pos
      FROM organization_positions LIMIT 1;
    SELECT to_char(failed_at, 'YYYY-MM-DD HH24:MI:SS') INTO v_failed_at FROM failed_jobs WHERE id = 1;
    SELECT to_char(created_at, 'YYYY-MM-DD HH24:MI:SS') INTO v_role_created FROM roles WHERE name = 'bau';
    SELECT payload::jsonb->>'settlement_time' INTO v_midtrans_settle FROM payment_webhook_events LIMIT 1;

    IF v_ep_booking_start IS DISTINCT FROM 1796547600
       OR v_ep_booking_due IS DISTINCT FROM 1795609851
       OR v_ep_booking_approved IS DISTINCT FROM 1795547200
       OR v_ep_payment_paid IS DISTINCT FROM 1795524869
       OR v_ep_maint_start IS DISTINCT FROM 1796556600
       OR v_ep_doc_gen IS DISTINCT FROM 1795547200
       OR v_ep_user_bau IS DISTINCT FROM 1795388201
       OR v_ep_cat IS DISTINCT FROM 1795388201
       OR v_ep_pos IS DISTINCT FROM 1795388201 THEN
        RAISE EXCEPTION 'FAIL-CLOSED: Epoch acuan awal tidak cocok (start=%, due=%, approved=%, paid=%, maint=%, doc=%, bau=%, cat=%, pos=%).',
            v_ep_booking_start, v_ep_booking_due, v_ep_booking_approved, v_ep_payment_paid,
            v_ep_maint_start, v_ep_doc_gen, v_ep_user_bau, v_ep_cat, v_ep_pos;
    END IF;
    IF v_failed_at IS DISTINCT FROM '2026-11-24 12:32:52'
       OR v_role_created IS DISTINCT FROM '2026-11-22 22:56:41'
       OR v_midtrans_settle IS DISTINCT FROM '2026-11-24 12:54:29' THEN
        RAISE EXCEPTION 'FAIL-CLOSED: Nilai pengecualian awal berubah.';
    END IF;
END $$;

-- 2. Targeted 72-column timestamptz correction across 19 non-empty tables
UPDATE users SET
    email_verified_at = CASE WHEN email_verified_at IS NOT NULL THEN (email_verified_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE facility_categories SET
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE facilities SET
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE facility_daily_rates SET
    approved_at = CASE WHEN approved_at IS NOT NULL THEN (approved_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE organization_positions SET
    revoked_at = CASE WHEN revoked_at IS NOT NULL THEN (revoked_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE bookings SET
    start_at = CASE WHEN start_at IS NOT NULL THEN (start_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    end_at = CASE WHEN end_at IS NOT NULL THEN (end_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    submitted_at = CASE WHEN submitted_at IS NOT NULL THEN (submitted_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    payment_due_at = CASE WHEN payment_due_at IS NOT NULL THEN (payment_due_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    approved_at = CASE WHEN approved_at IS NOT NULL THEN (approved_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    cancelled_at = CASE WHEN cancelled_at IS NOT NULL THEN (cancelled_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE booking_sessions SET
    start_at = CASE WHEN start_at IS NOT NULL THEN (start_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    end_at = CASE WHEN end_at IS NOT NULL THEN (end_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE guest_applicants SET
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    email_verified_at = CASE WHEN email_verified_at IS NOT NULL THEN (email_verified_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    email_verification_expires_at = CASE WHEN email_verification_expires_at IS NOT NULL THEN (email_verification_expires_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    tracking_expires_at = CASE WHEN tracking_expires_at IS NOT NULL THEN (tracking_expires_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE booking_approvals SET
    assigned_at = CASE WHEN assigned_at IS NOT NULL THEN (assigned_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    deadline_at = CASE WHEN deadline_at IS NOT NULL THEN (deadline_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    decided_at = CASE WHEN decided_at IS NOT NULL THEN (decided_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    last_reminded_at = CASE WHEN last_reminded_at IS NOT NULL THEN (last_reminded_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    escalated_at = CASE WHEN escalated_at IS NOT NULL THEN (escalated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE booking_status_histories SET
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE booking_documents SET
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE payments SET
    expires_at = CASE WHEN expires_at IS NOT NULL THEN (expires_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    paid_at = CASE WHEN paid_at IS NOT NULL THEN (paid_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    last_notified_at = CASE WHEN last_notified_at IS NOT NULL THEN (last_notified_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE rental_invoices SET
    issued_at = CASE WHEN issued_at IS NOT NULL THEN (issued_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    due_at = CASE WHEN due_at IS NOT NULL THEN (due_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    paid_at = CASE WHEN paid_at IS NOT NULL THEN (paid_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    email_sent_at = CASE WHEN email_sent_at IS NOT NULL THEN (email_sent_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    voided_at = CASE WHEN voided_at IS NOT NULL THEN (voided_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE payment_webhook_events SET
    received_at = CASE WHEN received_at IS NOT NULL THEN (received_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    processed_at = CASE WHEN processed_at IS NOT NULL THEN (processed_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE maintenance_tasks SET
    handover_start_at = CASE WHEN handover_start_at IS NOT NULL THEN (handover_start_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    handover_end_at = CASE WHEN handover_end_at IS NOT NULL THEN (handover_end_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    scheduled_start_at = CASE WHEN scheduled_start_at IS NOT NULL THEN (scheduled_start_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    scheduled_end_at = CASE WHEN scheduled_end_at IS NOT NULL THEN (scheduled_end_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    verified_at = CASE WHEN verified_at IS NOT NULL THEN (verified_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE maintenance_status_histories SET
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE facility_blocks SET
    start_at = CASE WHEN start_at IS NOT NULL THEN (start_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    end_at = CASE WHEN end_at IS NOT NULL THEN (end_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    released_at = CASE WHEN released_at IS NOT NULL THEN (released_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE generated_documents SET
    generated_at = CASE WHEN generated_at IS NOT NULL THEN (generated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    revoked_at = CASE WHEN revoked_at IS NOT NULL THEN (revoked_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END,
    updated_at = CASE WHEN updated_at IS NOT NULL THEN (updated_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

UPDATE activity_logs SET
    created_at = CASE WHEN created_at IS NOT NULL THEN (created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta' END;

-- 3. Post-check before COMMIT & atomic audit marker in cutover_audit schema
CREATE SCHEMA IF NOT EXISTS cutover_audit;
CREATE TABLE IF NOT EXISTS cutover_audit.applied_cutovers (
    cutover_key text PRIMARY KEY,
    applied_at timestamp with time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
    applied_by text NOT NULL,
    target_db text NOT NULL,
    corrected_columns integer NOT NULL
);

INSERT INTO cutover_audit.applied_cutovers (cutover_key, applied_by, target_db, corrected_columns)
VALUES ('P8B4-ASIA-JAKARTA-20261125', current_user, current_database(), 72);

DO $$
DECLARE
    v_ep_booking_start bigint;
    v_ep_booking_due bigint;
    v_ep_booking_approved bigint;
    v_ep_payment_paid bigint;
    v_ep_maint_start bigint;
    v_ep_doc_gen bigint;
    v_ep_user_bau bigint;
    v_ep_cat bigint;
    v_ep_pos bigint;
    v_failed_at text;
    v_role_created text;
    v_midtrans_settle text;
    v_public_tables integer;
    v_booking_status text;
    v_payment_status text;
    v_invoice_status text;
BEGIN
    SELECT EXTRACT(EPOCH FROM start_at)::bigint,
           EXTRACT(EPOCH FROM payment_due_at)::bigint,
           EXTRACT(EPOCH FROM approved_at)::bigint,
           status
      INTO v_ep_booking_start, v_ep_booking_due, v_ep_booking_approved, v_booking_status
      FROM bookings WHERE booking_code = 'EXT-20261124-B3PJXJ';
    SELECT EXTRACT(EPOCH FROM paid_at)::bigint, status
      INTO v_ep_payment_paid, v_payment_status
      FROM payments WHERE order_id = 'PAY-EXT-20261124-B3PJXJ-ZPAXGP';
    SELECT status INTO v_invoice_status FROM rental_invoices LIMIT 1;
    SELECT EXTRACT(EPOCH FROM scheduled_start_at)::bigint INTO v_ep_maint_start FROM maintenance_tasks LIMIT 1;
    SELECT EXTRACT(EPOCH FROM generated_at)::bigint INTO v_ep_doc_gen FROM generated_documents LIMIT 1;
    SELECT EXTRACT(EPOCH FROM created_at)::bigint INTO v_ep_user_bau FROM users WHERE login_id = 'stage6b2p_bau';
    SELECT EXTRACT(EPOCH FROM created_at)::bigint INTO v_ep_cat FROM facility_categories LIMIT 1;
    SELECT EXTRACT(EPOCH FROM created_at)::bigint INTO v_ep_pos FROM organization_positions LIMIT 1;
    SELECT to_char(failed_at, 'YYYY-MM-DD HH24:MI:SS') INTO v_failed_at FROM failed_jobs WHERE id = 1;
    SELECT to_char(created_at, 'YYYY-MM-DD HH24:MI:SS') INTO v_role_created FROM roles WHERE name = 'bau';
    SELECT payload::jsonb->>'settlement_time' INTO v_midtrans_settle FROM payment_webhook_events LIMIT 1;
    SELECT count(*) INTO v_public_tables FROM pg_tables WHERE schemaname = 'public';

    IF v_ep_booking_start IS DISTINCT FROM 1796522400
       OR v_ep_booking_due IS DISTINCT FROM 1795584651
       OR v_ep_booking_approved IS DISTINCT FROM 1795522000
       OR v_ep_payment_paid IS DISTINCT FROM 1795499669
       OR v_ep_maint_start IS DISTINCT FROM 1796531400
       OR v_ep_doc_gen IS DISTINCT FROM 1795522000
       OR v_ep_user_bau IS DISTINCT FROM 1795363001
       OR v_ep_cat IS DISTINCT FROM 1795363001
       OR v_ep_pos IS DISTINCT FROM 1795363001 THEN
        RAISE EXCEPTION 'FAIL-CLOSED POST-CHECK: Epoch pasca-koreksi tidak sesuai.';
    END IF;
    IF v_booking_status IS DISTINCT FROM 'approved'
       OR v_payment_status IS DISTINCT FROM 'paid'
       OR v_invoice_status IS DISTINCT FROM 'paid' THEN
        RAISE EXCEPTION 'FAIL-CLOSED POST-CHECK: Status bisnis berubah.';
    END IF;
    IF v_failed_at IS DISTINCT FROM '2026-11-24 12:32:52'
       OR v_role_created IS DISTINCT FROM '2026-11-22 22:56:41'
       OR v_midtrans_settle IS DISTINCT FROM '2026-11-24 12:54:29' THEN
        RAISE EXCEPTION 'FAIL-CLOSED POST-CHECK: Kolom pengecualian ikut berubah.';
    END IF;
    IF v_public_tables IS DISTINCT FROM 49 THEN
        RAISE EXCEPTION 'FAIL-CLOSED POST-CHECK: Jumlah tabel public berubah (%).', v_public_tables;
    END IF;
END $$;

COMMIT;
