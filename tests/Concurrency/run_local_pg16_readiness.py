"""Run from repository root. Only creates a new labeled, ephemeral Docker Desktop PG16 cluster."""
import base64
import concurrent.futures
import http.cookiejar
import json
import os
import re
import secrets
import socket
import subprocess as sp
import tempfile
import time
from pathlib import Path
from urllib import parse, request
import xml.etree.ElementTree as ET

root = Path.cwd()
build = root / 'output/release-checks/build-local-readiness'
assert (build / 'vendor/autoload.php').is_file() and not (build / '.env').exists()
nonce = secrets.token_hex(16)
marker = 'sifora_regression_' + nonce
name = 'sifora-local-pg16-' + nonce
db = 'sifora_production'  # exact production guard, inside ephemeral tmpfs container
docker = ['docker', '--context', 'desktop-linux']
admin, migrator, runtime, regression, initial = [secrets.token_hex(24) + 'Aa!' for _ in range(5)]
env = dict(os.environ, POSTGRES_PASSWORD=admin)
def run(args, **kwargs):
    return sp.run(args, capture_output=True, text=True, timeout=180, **kwargs)
def check(condition, message):
    if not condition:
        raise RuntimeError(message)
def sql(query, database=db, username='postgres', password=admin):
    result = run(docker + ['exec','-i','-e','PGPASSWORD',name,'psql','-XAtq','-v','ON_ERROR_STOP=1','-h','127.0.0.1','-U',username,'-d',database],
                 input=query, env=dict(env, PGPASSWORD=password))
    check(result.returncode == 0, 'SQL failed: '+str(result.stderr.splitlines()[:1]).replace(password,'[redacted]'))
    return result.stdout.strip()
def wait_for(probe):
    for _ in range(120):
        if probe(): return
        time.sleep(.25)
    raise RuntimeError('Timed out waiting for isolated test')
image='postgres:16.15-bookworm'
check(run(docker+['context','inspect','desktop-linux','--format','{{.Endpoints.docker.Host}}']).stdout.strip().startswith('npipe:'),'nonlocal Docker')
start=run(docker+['run','-d','--rm','--name',name,'--label','sifora.purpose=temporary-readiness','-e','POSTGRES_PASSWORD','--tmpfs','/var/lib/postgresql/data:rw','-p','127.0.0.1::5432',image,'-c','cluster_name='+marker],env=env)
check(start.returncode==0,'container startup failed')
try:
    port=run(docker+['port',name,'5432/tcp']).stdout.strip().split(':')[-1]
    check(port.isdigit() and int(port)>=20000,'unexpected loopback port')
    wait_for(lambda: run(docker+['exec',name,'pg_isready','-h','127.0.0.1']).returncode==0)
    check(sql("select current_setting('cluster_name')||':'||current_setting('server_version_num')",'postgres')==marker+':160015','cluster identity')
    sql(f"""create role migrator login password '{migrator}';
        create role runtime login password '{runtime}';
        create role {marker} login password '{regression}';
        create database {db} owner migrator;
        create database {marker} owner {marker};
        revoke all on database {db} from public;
        grant connect on database {db} to runtime;""",'postgres')
    sql("""create extension pgcrypto; revoke create on schema public from public;
        grant usage on schema public to runtime;
        alter default privileges for role migrator in schema public grant select,insert,update,delete on tables to runtime;
        alter default privileges for role migrator in schema public grant usage,select on sequences to runtime;""")
    cfg=dict(env,APP_ENV='production',APP_DEBUG='false',APP_URL='http://127.0.0.1',APP_TIMEZONE='Asia/Jakarta',DB_TIMEZONE='Asia/Jakarta',DB_URL='',DB_CONNECTION='pgsql',DB_HOST='127.0.0.1',DB_PORT=port,DB_DATABASE=db,DB_USERNAME='runtime',DB_PASSWORD=runtime,APP_KEY='base64:'+base64.b64encode(os.urandom(32)).decode(),SESSION_DRIVER='file',SESSION_SECURE_COOKIE='false',CACHE_STORE='array',QUEUE_CONNECTION='sync',MAIL_MAILER='array',MIDTRANS_SERVER_KEY='',MIDTRANS_SIGNATURE_SECRET_KEY='',MIDTRANS_PRODUCTION='false',MIDTRANS_PRODUCTION_MERCHANT_VERIFIED='false',SIFORA_DOCUMENTS_OFFICIALLY_APPROVED='false',SIFORA_PROBE_CLUSTER=marker,SIFORA_TEST_INITIAL_PASSWORD=initial)
    check(sql("select count(*) from pg_tables where schemaname='public'")=='0','schema not empty')
    migration=run(['php','artisan','migrate','--force','--no-interaction'],cwd=build,env=dict(cfg,DB_USERNAME='migrator',DB_PASSWORD=migrator))
    check(migration.returncode==0,'migration failed')
    expected=sorted(p.stem for p in (root/'database/migrations').glob('*.php'))
    check(len(expected)==33 and sql('select migration from migrations order by migration').splitlines()==expected,'migration inventory')
    tables=sql("select tablename from pg_tables where schemaname='public'").splitlines()
    check(all(sql('select count(*) from "'+t+'"')=='0' for t in tables if t!='migrations'),'business rows present')
    invalid=sql("""select (select count(*) from pg_constraint where connamespace='public'::regnamespace and not convalidated)
        +(select count(*) from pg_index i join pg_class t on t.oid=i.indrelid where t.relnamespace='public'::regnamespace and not(i.indisvalid and i.indisready))
        +(select count(*) from pg_tables t where schemaname='public' and not exists(select 1 from pg_index where indrelid=quote_ident(t.tablename)::regclass and indisprimary))""")
    check(invalid=='0','invalid schema objects or missing primary key')
    metadata=sql("""select contype,count(*) from pg_constraint where connamespace='public'::regnamespace group by contype order by contype""")
    check(sql("select count(*) from information_schema.columns where table_schema='public' and column_name='id' and data_type='uuid' and coalesce(column_default,'') not like '%gen_random_uuid%'")=='0','UUID default mismatch')
    check(sql("select data_type from information_schema.columns where table_schema='public' and table_name='bookings' and column_name='start_at'")=='timestamp with time zone','booking time type')
    rights=sql("""select rolsuper or rolcreaterole or rolcreatedb or rolreplication or rolbypassrls
        or has_schema_privilege(current_user,'public','create') or has_database_privilege(current_user,current_database(),'create,temp')
        from pg_roles where rolname=current_user""",username='runtime',password=runtime)
    check(rights=='f','runtime privileges too broad')
    denied=run(docker+['exec','-i','-e','PGPASSWORD',name,'psql','-XAtq','-v','ON_ERROR_STOP=1','-h','127.0.0.1','-U','runtime','-d',db],input='begin; create table ddl_probe(id int); rollback;',env=dict(env,PGPASSWORD=runtime))
    check(denied.returncode!=0 and 'permission denied' in denied.stderr,'DDL not denied')
    print('PG16.15 migrations=33 empty_tables_excluding_migrations=',len(tables)-1,'constraints=',metadata.replace('\n',','),'invalid=0 runtime_DDL=denied',flush=True)
    def probe(settings):
        return run(['php',str(root/'tests/Concurrency/production_bau_probe.php')],cwd=build,env=settings).returncode
    check(probe(dict(cfg,DB_DATABASE=marker,DB_USERNAME=marker,DB_PASSWORD=regression))==1,'wrong target accepted')
    check(probe(dict(cfg,APP_ENV='testing'))==1,'wrong environment accepted')
    # Hold the command's lock until BOTH independent processes are actually waiting.
    locker=sp.Popen(docker+['exec','-i',name,'psql','-XAtq','-U','postgres','-d',db],stdin=sp.PIPE,stdout=sp.PIPE,text=True)
    locker.stdin.write("select pg_advisory_lock(hashtext('sifora:bootstrap-bau-production'));\n"); locker.stdin.flush()
    locker.stdout.readline()
    with concurrent.futures.ThreadPoolExecutor(2) as pool:
        attempts=[pool.submit(probe,cfg) for _ in range(2)]
        try:
            wait_for(lambda: sql("select count(*) from pg_stat_activity where usename='runtime' and wait_event='advisory'")=='2')
        finally:
            locker.communicate("\\q\n",timeout=15)
        check(sorted(p.result() for p in attempts)==[0,1],'race result')
    check(probe(cfg)==1,'second bootstrap allowed')
    check(sql("select count(*) from users where must_change_password and account_status='active'")=='1','bootstrap user')
    check(sql("select name||':'||guard_name from roles")=='bau:web' and sql('select count(*) from model_has_roles')=='1' and sql('select count(*) from permissions')=='0','bootstrap role grant')
    check(sql("select count(*) from activity_logs where action='bau.production.bootstrap'")=='1','audit event')
    print('bootstrap first=success second=denied simultaneous=1/2 wrong_db=denied nonprod=denied',flush=True)
    # Exercise actual web login/session/CSRF and password change against the runtime role.
    with socket.socket() as sock:
        sock.bind(('127.0.0.1',0)); webport=sock.getsockname()[1]
    url=f'http://127.0.0.1:{webport}'
    server=sp.Popen(['php','-S',f'127.0.0.1:{webport}','-t','public','public/index.php'],cwd=build,env=dict(cfg,APP_URL=url),stdout=sp.DEVNULL,stderr=sp.DEVNULL)
    try:
        browser=request.build_opener(request.ProxyHandler({}),request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        def visit(path,values=None):
            with browser.open(url+path,parse.urlencode(values).encode() if values else None,timeout=10) as resp:
                return parse.urlsplit(resp.url).path,resp.read().decode()
        def listening():
            with socket.socket() as sock: return sock.connect_ex(('127.0.0.1',webport))==0
        wait_for(listening)
        def csrf(page): return re.search(r'name="_token"[^>]*value="([^"]+)"',page)[1]
        page=visit('/login')[1]
        path,page=visit('/login',dict(identifier='LOCAL-BAU',password=initial,_token=csrf(page)))
        check(path=='/password/change' and visit('/dashboard')[0]==path,'first login gate')
        replacement='Aa!'+secrets.token_hex(22)
        path,_=visit('/password/change',dict(current_password=initial,password=replacement,password_confirmation=replacement,_token=csrf(page)))
        check(path=='/admin/dashboard' and sql('select must_change_password from users')=='f','password change completion: '+path)
        print('BAU initial login and mandatory password rotation verified',flush=True)
    finally:
        server.terminate(); server.wait()
    # PHPUnit uses a separate empty database and random credential on this same disposable cluster.
    xml=ET.parse(root/'phpunit.xml')
    for key,value in dict(DB_CONNECTION='pgsql',DB_DATABASE=marker,DB_USERNAME=marker,DB_PORT=port,DB_HOST='127.0.0.1',SIFORA_PG_TESTING='1',SIFORA_PG16_TEST_NONCE=nonce).items():
        node=xml.find(f"./php/env[@name='{key}']")
        if node is None: node=ET.SubElement(xml.find('php'),'env',name=key)
        node.set('force','true');node.set('value',value)
    xmlpath=root/('.phpunit-pg16-'+nonce+'.xml')
    try:
        xml.write(xmlpath)
        pattern='production_payment_configuration|production_guest_permit|production_checkout_never|personal_booking_reaches|mandated_organization_reaches|PostgresTimezoneRegressionTest|public_verification_page_does_not_leak|background_replays_after_final'
        result=run(['php','vendor/bin/phpunit','-c',str(xmlpath),'--no-progress','--filter',pattern],cwd=root,env=dict(os.environ,DB_PASSWORD=regression))
        # Avoid printing SQL exception bindings if an assertion fails.
        if result.returncode: print('PG PHPUnit failed',flush=True)
        else: print(result.stdout.strip(),flush=True)
        check(result.returncode==0,'PG16 feature regression')
    finally: xmlpath.unlink(missing_ok=True)
finally:
    check(run(docker+['stop',name]).returncode==0,'cleanup failed')
