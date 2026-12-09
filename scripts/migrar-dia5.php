<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/sql-import.php';
require_once __DIR__ . '/migrar-dia4.php';

function migrateDia5(PDO $p): void {
    // Asegura prerrequisitos del Día 4 sin borrar datos existentes.
    migrateDia4($p);
    importarSQL($p, __DIR__ . '/../database/dia5.sql');

    $database = (string)$p->query('SELECT DATABASE()')->fetchColumn();
    $add = function (string $table, string $column, string $ddl) use ($p, $database): void {
        $s = $p->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=? AND table_name=? AND column_name=?');
        $s->execute([$database, $table, $column]);
        if (!(int)$s->fetchColumn()) {
            $p->exec('ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` ' . $ddl);
        }
    };

    $add('accion', 'plan_r01_id', 'INT NULL');
    $add('accion', 'cargo_o_canal', 'VARCHAR(200) NULL');
    $add('accion', 'pertinencia', "VARCHAR(20) NULL");
    $add('accion', 'confianza', 'VARCHAR(80) NULL');
    $add('accion', 'afirmaciones_citadas', 'VARCHAR(500) NULL');
    $add('accion', 'es_verificacion', 'BOOLEAN NOT NULL DEFAULT 0');
    $add('accion', 'es_simulado', 'BOOLEAN NOT NULL DEFAULT 0');
    $add('accion', 'detalle', 'TEXT NULL');

    // Agregar FK accion.plan_r01_id -> plan_r01(id) si no existe todavía.
    $fk = $p->prepare("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=? AND TABLE_NAME='accion' AND CONSTRAINT_NAME='fk_accion_plan_r01'");
    $fk->execute([$database]);
    if (!(int)$fk->fetchColumn()) {
        $p->exec('ALTER TABLE `accion` ADD CONSTRAINT `fk_accion_plan_r01` FOREIGN KEY (`plan_r01_id`) REFERENCES `plan_r01`(`id`)');
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    migrateDia5(db());
    echo "Migración Día 5 aplicada. Se conservaron todas las evidencias e historial previos.\n";
}
