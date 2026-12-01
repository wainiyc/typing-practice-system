<?php
/**
 * 数据库连接（全程 PDO 预处理，杜绝 SQL 注入）
 */

function db()
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, array(
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ));
    return $pdo;
}

/** 执行查询，返回 PDOStatement */
function dbq($sql, $params = array())
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/** 取单行，无结果返回 null */
function db_one($sql, $params = array())
{
    $row = dbq($sql, $params)->fetch();
    return $row === false ? null : $row;
}

/** 取多行 */
function db_all($sql, $params = array())
{
    return dbq($sql, $params)->fetchAll();
}

/** 取单个值 */
function db_val($sql, $params = array(), $default = null)
{
    $v = dbq($sql, $params)->fetchColumn();
    return $v === false ? $default : $v;
}
