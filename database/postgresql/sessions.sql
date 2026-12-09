-- After schema.sql, run as the schema owner.
BEGIN;

CREATE TABLE public.bloomco_sessions (
  session_key CHAR(64) COLLATE "C" PRIMARY KEY,
  data TEXT NOT NULL,
  expires_at TIMESTAMPTZ NOT NULL
);
CREATE INDEX idx_bloomco_sessions_expiry ON public.bloomco_sessions (expires_at);

ALTER TABLE public.bloomco_sessions ENABLE ROW LEVEL SECURITY;
CREATE POLICY bloomco_php ON public.bloomco_sessions FOR ALL TO bloomco_runtime USING (true) WITH CHECK (true);
REVOKE ALL ON TABLE public.bloomco_sessions FROM PUBLIC;
DO $$
DECLARE
  api_role TEXT;
BEGIN
  FOR api_role IN SELECT rolname FROM pg_roles WHERE rolname IN ('anon', 'authenticated', 'service_role')
  LOOP
    EXECUTE format('REVOKE ALL ON TABLE public.bloomco_sessions FROM %I', api_role);
  END LOOP;
END;
$$;
GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE public.bloomco_sessions TO bloomco_runtime;

COMMIT;
