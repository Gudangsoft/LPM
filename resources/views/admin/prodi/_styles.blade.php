<style>
    /* ===== Halaman Program Studi ===== */
    .pr-hero {
        position: relative; overflow: hidden; border-radius: 1rem; color: #fff;
        background: var(--primary-gradient, linear-gradient(135deg, #1e40af, #1e3a8a));
        padding: 1.5rem 1.75rem; margin-bottom: 1.5rem;
        box-shadow: 0 10px 30px -12px rgba(30, 64, 175, .55);
    }
    .pr-hero::before, .pr-hero::after {
        content: ""; position: absolute; border-radius: 50%; background: rgba(255, 255, 255, .08); pointer-events: none;
    }
    .pr-hero::before { width: 260px; height: 260px; right: -70px; top: -110px; }
    .pr-hero::after { width: 160px; height: 160px; right: 140px; bottom: -90px; }
    .pr-hero .breadcrumb { margin: 0; --bs-breadcrumb-divider-color: rgba(255,255,255,.6); }
    .pr-hero .breadcrumb a { color: rgba(255,255,255,.85); text-decoration: none; }
    .pr-hero .breadcrumb-item.active { color: #fff; }
    .pr-hero-icon {
        width: 56px; height: 56px; border-radius: 1rem; flex: none;
        display: grid; place-items: center; font-size: 1.6rem;
        background: rgba(255,255,255,.18); backdrop-filter: blur(4px);
    }
    .pr-hero h1 { font-size: 1.5rem; font-weight: 700; margin: 0 0 .25rem; }
    .pr-hero p { margin: 0; opacity: .85; }
    .pr-hero .btn-light { font-weight: 600; }

    .pr-stat {
        display: flex; align-items: center; gap: .9rem; background: #fff; border-radius: .9rem;
        padding: 1rem 1.1rem; border: 1px solid #e8ecf4; height: 100%;
        transition: transform .2s, box-shadow .2s;
    }
    .pr-stat:hover { transform: translateY(-3px); box-shadow: 0 12px 24px -14px rgba(15, 23, 42, .35); }
    .pr-stat-icon { width: 46px; height: 46px; border-radius: .8rem; display: grid; place-items: center; font-size: 1.3rem; flex: none; }
    .pr-stat-num { font-size: 1.6rem; font-weight: 700; line-height: 1.1; color: #0f172a; }
    .pr-stat-label { font-size: .8rem; color: #64748b; }
    .ic-blue { background: #dbeafe; color: #1d4ed8; }
    .ic-green { background: #dcfce7; color: #15803d; }
    .ic-amber { background: #fef3c7; color: #b45309; }
    .ic-violet { background: #ede9fe; color: #6d28d9; }

    .pr-card { border: 1px solid #e8ecf4; border-radius: 1rem; overflow: hidden; box-shadow: 0 4px 18px -12px rgba(15, 23, 42, .25); background: #fff; }
    .pr-card > .pr-card-head { padding: 1rem 1.25rem; border-bottom: 1px solid #eef1f7; background: #fafbfe; }
    .pr-card-title { font-weight: 600; margin: 0; display: flex; align-items: center; gap: .5rem; }
    .pr-card-title i { color: var(--primary-color, #1e40af); }

    .pr-table thead th {
        font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: #64748b;
        background: #f6f8fc; border-bottom: 1px solid #e8ecf4; padding: .8rem 1rem; white-space: nowrap;
    }
    .pr-table td { padding: .85rem 1rem; vertical-align: middle; border-color: #f0f3f9; }
    .pr-table tbody tr { transition: background .15s; }
    .pr-table tbody tr:hover { background: #f5f8ff; }
    .pr-avatar {
        width: 40px; height: 40px; border-radius: .75rem; display: grid; place-items: center; flex: none;
        font-weight: 700; font-size: .8rem; color: #fff;
    }
    .jj-D3 { background: linear-gradient(135deg, #06b6d4, #0891b2); }
    .jj-D4 { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
    .jj-S1 { background: linear-gradient(135deg, #22c55e, #15803d); }
    .jj-S2 { background: linear-gradient(135deg, #f59e0b, #d97706); }
    .jj-S3 { background: linear-gradient(135deg, #a855f7, #7e22ce); }
    .jj-custom { background: linear-gradient(135deg, #64748b, #334155); font-size: .7rem; }
    .pr-kode { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: .8rem; background: #eef2ff; color: #3730a3; padding: .15rem .5rem; border-radius: .4rem; }
    .pr-pill { display: inline-flex; align-items: center; gap: .3rem; font-size: .75rem; font-weight: 600; padding: .25rem .65rem; border-radius: 999px; }
    .pr-pill.on { background: #dcfce7; color: #15803d; }
    .pr-pill.off { background: #fee2e2; color: #b91c1c; }
    .pr-pill .dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .pr-act { width: 34px; height: 34px; padding: 0; display: inline-grid; place-items: center; border-radius: .6rem; }
    .pr-search { position: relative; }
    .pr-search i { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: #94a3b8; }
    .pr-search input { padding-left: 2.4rem; border-radius: .7rem; }
    .pr-empty { padding: 3rem 1rem; text-align: center; color: #64748b; }
    .pr-empty i { font-size: 3rem; color: #cbd5e1; display: block; margin-bottom: .5rem; }

    /* Form */
    .pr-section { display: flex; align-items: center; gap: .6rem; font-weight: 600; color: #0f172a; margin: .25rem 0 1rem; }
    .pr-section .num { width: 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; background: var(--primary-color, #1e40af); color: #fff; font-size: .8rem; }
    .pr-form .form-control, .pr-form .form-select { border-radius: .7rem; padding: .6rem .9rem; border-color: #dbe1ee; }
    .pr-form .form-control:focus, .pr-form .form-select:focus { box-shadow: 0 0 0 .25rem rgba(30, 64, 175, .12); border-color: #93a8e8; }
    .pr-form .form-label { font-weight: 600; font-size: .85rem; color: #334155; }
    .pr-toggle { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .9rem 1rem; border: 1px dashed #cbd5e1; border-radius: .8rem; background: #f8fafc; }
    .pr-preview { text-align: center; padding: 1.5rem 1rem; }
    .pr-preview .pr-avatar { width: 72px; height: 72px; font-size: 1.3rem; margin: 0 auto .75rem; border-radius: 1.2rem; }

    /* Detail */
    .pr-info { list-style: none; margin: 0; padding: 0; }
    .pr-info li { display: flex; gap: .8rem; padding: .75rem 0; border-bottom: 1px dashed #e8ecf4; }
    .pr-info li:last-child { border-bottom: 0; }
    .pr-info .ico { width: 34px; height: 34px; border-radius: .6rem; display: grid; place-items: center; background: #eef2ff; color: #3730a3; flex: none; }
    .pr-info small { display: block; color: #64748b; font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; }
    .pr-info strong { font-weight: 600; color: #0f172a; }
</style>
