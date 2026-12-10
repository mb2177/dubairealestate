#!/usr/bin/env python3
"""Собирает готовые к загрузке архивы: общий шаблон + site.json проекта (+ img/, если есть).
Запуск:  python3 build.py            все проекты из sites/
         python3 build.py domain.com один проект
"""
import json, sys, time, zipfile, pathlib

ROOT = pathlib.Path(__file__).parent
TEMPLATE, SITES, DIST = ROOT / "template", ROOT / "sites", ROOT / "dist"

def check(domain, cfg):
    warn = []
    if cfg.get("domain") != domain:
        warn.append(f'в site.json domain = "{cfg.get("domain")}", а папка называется {domain}')
    c, l, a = cfg.get("company", {}), cfg.get("leads", {}), cfg.get("analytics", {})
    if not (l.get("email") or l.get("webhook")):
        warn.append("в site.json пустой leads.email: получатель заявок должен лежать на сервере в data/local.json (см. README)")
    if not c.get("name"): warn.append("нет названия компании (company.name)")
    if not c.get("permit"): warn.append("нет номера разрешения на рекламу (company.permit) и QR")
    if not any(a.get(k) for k in ("gtm_id", "ga4_id", "google_ads_id", "meta_pixel_id")):
        warn.append("аналитика не подключена (analytics.*)")
    return warn

def build(domain):
    folder = SITES / domain
    cfg = json.loads((folder / "site.json").read_text(encoding="utf-8"))
    DIST.mkdir(exist_ok=True)
    out = DIST / f"{domain}.zip"
    with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as z:
        def add(name, data):
            # права 644 задаём явно: с другими (например 600 у .htaccess) сайт отвечает "403 Доступ запрещён"
            info = zipfile.ZipInfo(name, time.localtime()[:6])
            info.external_attr = (0o100644 << 16)
            info.compress_type = zipfile.ZIP_DEFLATED
            z.writestr(info, data)
        # htaccess-extra.txt: строки хостинга (версия PHP из cPanel), дописываются в конец .htaccess
        extra = folder / "htaccess-extra.txt"
        for f in sorted(TEMPLATE.rglob("*")):
            if f.is_file() and f.name != "site.json":
                data = f.read_bytes()
                if f.name == ".htaccess" and extra.is_file():
                    data += b"\n" + extra.read_bytes()
                add(f.relative_to(TEMPLATE).as_posix(), data)
        for f in sorted(folder.rglob("*")):
            if f.is_file() and f != extra:
                add(f.relative_to(folder).as_posix(), f.read_bytes())
    print(f"{out.name}: готов")
    for w in check(domain, cfg):
        print("   !", w)

for d in (sys.argv[1:] or sorted(p.name for p in SITES.iterdir() if (p / "site.json").is_file() and not p.name.startswith("_"))):
    build(d)
