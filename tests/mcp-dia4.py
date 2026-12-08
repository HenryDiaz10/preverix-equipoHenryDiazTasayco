"""Integración MCP real por stdio y prueba negativa de permisos, sin IA ni VS Code."""
import asyncio
import json
import sys
import re
from pathlib import Path
from datetime import datetime

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / 'mcp'))
from servidor import connection
import pymysql
from mcp import ClientSession, StdioServerParameters
from mcp.client.stdio import stdio_client


async def main():
    report = {'fecha': datetime.now().astimezone().isoformat(), 'cliente': 'SDK oficial MCP por stdio; VS Code pendiente de prueba visual', 'checks': []}

    def check(name, ok, detail=None):
        report['checks'].append({'prueba': name, 'ok': bool(ok), 'detalle': detail})
        print(('PASS ' if ok else 'FAIL ') + name)
        if not ok:
            raise AssertionError(name)

    with connection() as conn, conn.cursor() as cursor:
        cursor.execute('SELECT CURRENT_USER() usuario')
        user = cursor.fetchone()['usuario']
        check('Cuenta MCP propia, distinta de root', user.split('@')[0].startswith('preverix_mcp'), user)
        cursor.execute('SHOW GRANTS')
        grants = [next(iter(row.values())) for row in cursor.fetchall()]
        sanitized = [re.sub(r" IDENTIFIED BY PASSWORD '[^']*'", '', g) for g in grants]
        check('Solo USAGE y SELECT, sin GRANT OPTION', all((g.startswith('GRANT USAGE ON ') or g.startswith('GRANT SELECT ON ')) and 'WITH GRANT OPTION' not in g for g in grants), sanitized)
        cursor.execute('SELECT codigo FROM cargo ORDER BY id LIMIT 1')
        code = cursor.fetchone()['codigo']
        conn.begin()
        try:
            cursor.execute("INSERT INTO cargo(codigo) VALUES ('DEMO-INSERT-NEGATIVO-MCP')")
            check('INSERT rechazado por permisos', False)
        except pymysql.MySQLError as error:
            check('INSERT rechazado por permisos', error.args[0] == 1142, {'codigo_mysql': error.args[0], 'mensaje': error.args[1]})
        finally:
            conn.rollback()

    params = StdioServerParameters(command=sys.executable, args=[str(ROOT / 'mcp' / 'servidor.py')], cwd=str(ROOT))
    async with stdio_client(params) as (read, write), ClientSession(read, write) as client:
        await client.initialize()
        listing = await client.list_tools()
        names = {t.name for t in listing.tools}
        check('MCP inicializa y publica exactamente dos herramientas', names == {'buscar_cargos', 'ver_afirmaciones'})
        result = await client.call_tool('buscar_cargos', {'familia': 'contratos', 'nivel': '', 'solo_sin_titular': True})
        check('buscar_cargos no devuelve error de herramienta', not result.isError, result.content[0].text if result.isError else None)
        data = json.loads(result.content[0].text)
        check('buscar_cargos responde por MCP', not result.isError and 'cargos' in data, data)
        check('Solo cargos sin titular en la respuesta', all(r['sin_titular'] for r in data['cargos']))
        result = await client.call_tool('ver_afirmaciones', {'codigo': code})
        data = json.loads(result.content[0].text)
        check('ver_afirmaciones responde por MCP con fuentes y fechas', not result.isError and bool(data['afirmaciones']) and all({'estado_evidencia','vigencia','fuente_codigo','fecha_consulta','fecha_dato'} <= set(r) for r in data['afirmaciones']), data)
        result = await client.call_tool('buscar_cargos', {'familia': "' OR 1=1 --", 'nivel': '', 'solo_sin_titular': False})
        data = json.loads(result.content[0].text)
        check('Filtros parametrizados impiden inyección SQL', not data['cargos'])
    folder = ROOT / 'tests' / 'resultados-locales'
    folder.mkdir(exist_ok=True)
    (folder / 'mcp-dia4.json').write_text(json.dumps(report, ensure_ascii=False, indent=2), encoding='utf-8')
    print(f"{len(report['checks'])} comprobaciones MCP; 0 fallos.")


if __name__ == '__main__':
    asyncio.run(main())
