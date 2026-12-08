"""Prueba negativa visible para E5; no contiene credenciales ni cambia datos."""
from servidor import connection
import pymysql
import re

with connection() as conn, conn.cursor() as cursor:
    cursor.execute('SELECT CURRENT_USER() usuario')
    print('Usuario del servidor MCP:', cursor.fetchone()['usuario'])
    cursor.execute('SHOW GRANTS')
    for row in cursor.fetchall():
        print(re.sub(r" IDENTIFIED BY PASSWORD '[^']*'", '', next(iter(row.values()))))
    conn.begin()
    try:
        print("Intento: INSERT INTO cargo(codigo) VALUES ('DEMO-INSERT-NEGATIVO-MCP')")
        cursor.execute("INSERT INTO cargo(codigo) VALUES ('DEMO-INSERT-NEGATIVO-MCP')")
        raise RuntimeError('FALLO: la cuenta pudo escribir. No usarla para MCP.')
    except pymysql.MySQLError as error:
        if error.args[0] != 1142:
            raise
        print('CORRECTO: INSERT rechazado por permisos. MySQL 1142:', error.args[1])
    finally:
        conn.rollback()
