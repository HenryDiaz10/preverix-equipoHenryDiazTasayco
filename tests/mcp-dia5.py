"""Prueba de integración MCP Día 5: cuatro herramientas de solo lectura por stdio y cuenta SELECT."""
from __future__ import annotations

import asyncio
import json
import sys
from pathlib import Path

from mcp import ClientSession, StdioServerParameters
from mcp.client.stdio import stdio_client

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / 'mcp'))
import servidor  # noqa: E402


async def run_tests() -> dict:
    checks = []

    def rec(name: str, ok: bool, detail: str = ''):
        checks.append({'nombre': name, 'ok': ok, 'detalle': detail})
        print(f"{'PASS' if ok else 'FAIL'} {name}" + (f' — {detail}' if detail else ''))

    # 1. Comprobar permiso SELECT y rechazo INSERT con cuenta MCP
    try:
        with servidor.connection() as conn, conn.cursor() as cur:
            cur.execute('SELECT COUNT(*) n FROM celda_matriz')
            n = cur.fetchone()['n']
            rec('MCP cuenta SELECT lee celda_matriz', n >= 9, f'celdas={n}')
            try:
                cur.execute("INSERT INTO organizacion (razon_social,nombre_comercial,alias_es,alias_en,dominio_oficial) VALUES ('X','X','X','X','x')")
                rec('MCP rechaza INSERT (error 1142)', False, 'Permitió INSERT')
            except Exception as exc:
                rec('MCP rechaza INSERT (error 1142)', '1142' in str(exc), str(exc)[:120])
    except Exception as exc:
        rec('Conexión MySQL MCP', False, str(exc))

    # 2. Invocar las 4 herramientas vía stdio MCP
    params = StdioServerParameters(
        command=sys.executable,
        args=[str(ROOT / 'mcp' / 'servidor.py')],
        cwd=str(ROOT),
    )
    async with stdio_client(params) as (read, write):
        async with ClientSession(read, write) as session:
            await session.initialize()
            tools = await session.list_tools()
            names = sorted(t.name for t in tools.tools)
            rec('MCP expone exactamente 4 herramientas de solo lectura',
                names == ['buscar_cargos', 'ver_afirmaciones', 'ver_expediente', 'ver_vacios'],
                ', '.join(names))

            r1 = await session.call_tool('buscar_cargos', {'familia': 'Compras de bienes'})
            d1 = json.loads(r1.content[0].text)
            rec('MCP buscar_cargos devuelve cargos', len(d1.get('cargos', [])) >= 3, f"n={len(d1.get('cargos', []))}")

            r2 = await session.call_tool('ver_afirmaciones', {'codigo': 'ORG-1'})
            d2 = json.loads(r2.content[0].text)
            rec('MCP ver_afirmaciones ORG-1 devuelve A001-A005', len(d2.get('afirmaciones', [])) >= 5, f"n={len(d2.get('afirmaciones', []))}")

            r3 = await session.call_tool('ver_vacios', {'expediente_id': 1})
            d3 = json.loads(r3.content[0].text)
            rec('MCP ver_vacios devuelve 9 celdas y cobertura_total=false',
                len(d3.get('celdas', [])) == 9 and d3.get('cobertura_total') is False,
                f"vacios={len(d3.get('vacios', []))}")

            r4 = await session.call_tool('ver_expediente', {'expediente_id': 1})
            d4 = json.loads(r4.content[0].text)
            rec('MCP ver_expediente devuelve ficha, fuentes oficiales y acciones R01',
                bool(d4.get('expediente')) and len(d4.get('fuentes_oficiales', [])) >= 3 and len(d4.get('acciones_r01', [])) >= 6,
                f"fuentes={len(d4.get('fuentes_oficiales', []))}, acciones={len(d4.get('acciones_r01', []))}")

    fails = sum(1 for c in checks if not c['ok'])
    out = {'total': len(checks), 'fallos': fails, 'comprobaciones': checks}
    out_dir = ROOT / 'tests' / 'resultados-locales'
    out_dir.mkdir(parents=True, exist_ok=True)
    (out_dir / 'mcp-dia5.json').write_text(json.dumps(out, indent=2, ensure_ascii=False), encoding='utf-8')
    print(f"\nTotal MCP Día 5: {len(checks)} comprobaciones; {fails} fallos.")
    return out


if __name__ == '__main__':
    res = asyncio.run(run_tests())
    sys.exit(1 if res['fallos'] else 0)
