-- Все 12 предпочтений покупателя U001
SELECT user_id, preference_id, value, updated_at
FROM user_preferences WHERE user_id='U001' ORDER BY preference_id;

-- Проверка пяти матриц: количества строк
SELECT 'user_preferences' AS matrix, COUNT(*) AS rows_count FROM user_preferences
UNION ALL SELECT 'group_preferences', COUNT(*) FROM group_preferences
UNION ALL SELECT 'group_categories', COUNT(*) FROM group_categories
UNION ALL SELECT 'product_preferences', COUNT(*) FROM product_preferences
UNION ALL SELECT 'product_relations', COUNT(*) FROM product_relations;

-- Журнал действий одного покупателя
SELECT id,event_type,product_id,created_at FROM events
WHERE user_id='U001' ORDER BY created_at DESC;

-- Ручное изменение одного предпочтения (после теста вернуть прежнее значение)
UPDATE user_preferences SET value=0.99, updated_at=CURRENT_TIMESTAMP
WHERE user_id='U001' AND preference_id='P01';
