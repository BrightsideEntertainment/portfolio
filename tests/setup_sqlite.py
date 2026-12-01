#!/usr/bin/env python3
"""Baut aus db/schema.sql + db/seed.sql eine lokale SQLite-Testdatenbank (nur für Tests, nicht für Hostpoint).

Aufruf: python3 tests/setup_sqlite.py /tmp/portfolio-test.db
"""
import re
import sqlite3
import sys
from pathlib import Path

root = Path(__file__).resolve().parent.parent
target = Path(sys.argv[1])
if target.exists():
    target.unlink()


def to_sqlite(sql: str) -> str:
    sql = re.sub(r"SET NAMES utf8mb4;", "", sql)
    sql = re.sub(r"INT AUTO_INCREMENT PRIMARY KEY", "INTEGER PRIMARY KEY AUTOINCREMENT", sql)
    sql = re.sub(r"\) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;", ");", sql)
    sql = sql.replace("TINYINT(1)", "INTEGER").replace("CHAR(64)", "TEXT")
    sql = re.sub(r"\bYEAR\b", "INTEGER", sql)
    sql = sql.replace("INSERT IGNORE", "INSERT OR IGNORE")
    return sql


con = sqlite3.connect(target)
for name in ("db/schema.sql", "db/seed.sql"):
    con.executescript(to_sqlite((root / name).read_text(encoding="utf8")))
con.commit()
print("projects:", con.execute("select count(*) from projects").fetchone()[0],
      "categories:", con.execute("select count(*) from categories").fetchone()[0])
