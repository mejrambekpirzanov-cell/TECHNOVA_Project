# TECHNOVA — интернет-магазин с отдельным Data API

## 1. Описание проекта

Проект состоит из двух компонентов:

- `shop/` — PHP-интернет-магазин. Получает данные и отправляет события через HTTP API.
- `data-api/` — отдельный REST API на PHP, который работает с базой SQLite.

Интернет-магазин не обращается к SQLite напрямую. Доступ к базе данных выполняет только Data API.

## 2. Технологии

- PHP 8.0+
- Apache (XAMPP)
- SQLite
- PDO SQLite — только на стороне API
- JSON
- HTTP
- Git

## 3. Структура репозитория

```text
TECHNOVA_Project/
├── shop/
│   ├── app/
│   ├── public/
│   ├── data/
│   ├── docs/
│   ├── sql/
│   └── storage/
├── data-api/
│   ├── public/
│   │   └── v1/
│   ├── src/
│   ├── API.md
│   ├── README.md
│   └── config.example.php
└── .gitignore
