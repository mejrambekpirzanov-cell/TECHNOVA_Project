PRAGMA foreign_keys = ON;
CREATE TABLE IF NOT EXISTS groups (
  id TEXT PRIMARY KEY, name TEXT NOT NULL, description TEXT
);
CREATE TABLE IF NOT EXISTS users (
  id TEXT PRIMARY KEY, name TEXT NOT NULL, password_hash TEXT NOT NULL,
  group_code TEXT NOT NULL, behavior TEXT, FOREIGN KEY(group_code) REFERENCES groups(id)
);
CREATE TABLE IF NOT EXISTS user_groups (
  user_id TEXT NOT NULL, group_id TEXT NOT NULL, weight REAL NOT NULL DEFAULT 1,
  PRIMARY KEY(user_id, group_id), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(group_id) REFERENCES groups(id) ON DELETE CASCADE, CHECK(weight BETWEEN 0 AND 1)
);
CREATE TABLE IF NOT EXISTS categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT UNIQUE NOT NULL);
CREATE TABLE IF NOT EXISTS products (
  id TEXT PRIMARY KEY, name TEXT NOT NULL, category_id INTEGER NOT NULL,
  subcategory TEXT, price REAL NOT NULL, stock INTEGER NOT NULL DEFAULT 0,
  brand TEXT, variant TEXT, warranty INTEGER, status TEXT,
  FOREIGN KEY(category_id) REFERENCES categories(id)
);
CREATE TABLE IF NOT EXISTS preferences (id TEXT PRIMARY KEY, name TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS user_preferences (
  user_id TEXT NOT NULL, preference_id TEXT NOT NULL, value REAL NOT NULL,
  updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(user_id, preference_id),
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(preference_id) REFERENCES preferences(id), CHECK(value BETWEEN 0 AND 1)
);
CREATE TABLE IF NOT EXISTS group_preferences (
  group_id TEXT NOT NULL, preference_id TEXT NOT NULL, value REAL NOT NULL,
  PRIMARY KEY(group_id, preference_id),
  FOREIGN KEY(group_id) REFERENCES groups(id) ON DELETE CASCADE,
  FOREIGN KEY(preference_id) REFERENCES preferences(id), CHECK(value BETWEEN 0 AND 1)
);
CREATE TABLE IF NOT EXISTS group_categories (
  group_id TEXT NOT NULL, category_id INTEGER NOT NULL, value REAL NOT NULL,
  PRIMARY KEY(group_id, category_id),
  FOREIGN KEY(group_id) REFERENCES groups(id) ON DELETE CASCADE,
  FOREIGN KEY(category_id) REFERENCES categories(id), CHECK(value BETWEEN 0 AND 1)
);
CREATE TABLE IF NOT EXISTS product_preferences (
  product_id TEXT NOT NULL, preference_id TEXT NOT NULL, value REAL NOT NULL,
  PRIMARY KEY(product_id, preference_id),
  FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY(preference_id) REFERENCES preferences(id), CHECK(value BETWEEN 0 AND 1)
);
CREATE TABLE IF NOT EXISTS product_relations (
  source_product_id TEXT NOT NULL, target_product_id TEXT NOT NULL,
  relation_type TEXT NOT NULL, weight REAL NOT NULL,
  PRIMARY KEY(source_product_id,target_product_id,relation_type),
  FOREIGN KEY(source_product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY(target_product_id) REFERENCES products(id) ON DELETE CASCADE,
  CHECK(weight BETWEEN 0 AND 1), CHECK(source_product_id <> target_product_id)
);
CREATE TABLE IF NOT EXISTS sessions (
  id TEXT PRIMARY KEY, user_id TEXT NOT NULL, visit_number INTEGER,
  started_at TEXT, ended_at TEXT, visitor_type TEXT, entry_profile TEXT,
  FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE IF NOT EXISTS events (
  id TEXT PRIMARY KEY, session_id TEXT, user_id TEXT NOT NULL, product_id TEXT,
  event_type TEXT NOT NULL, details TEXT, created_at TEXT,
  FOREIGN KEY(session_id) REFERENCES sessions(id),
  FOREIGN KEY(user_id) REFERENCES users(id),
  FOREIGN KEY(product_id) REFERENCES products(id)
);
CREATE TABLE IF NOT EXISTS event_rules (
  event_type TEXT PRIMARY KEY, weight REAL NOT NULL, description TEXT
);
CREATE INDEX IF NOT EXISTS idx_events_user ON events(user_id);
CREATE INDEX IF NOT EXISTS idx_events_product ON events(product_id);
CREATE INDEX IF NOT EXISTS idx_products_category ON products(category_id);
