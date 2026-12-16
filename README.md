# Прокси для YouTube

Пакет Joomla 6 (совместим с 5.1+): сбор публичных прокси, проверка YouTube, крон по GET, живые адреса по API. Список только в админке.

Установочный архив: [dist/pkg_ytproxies-1.0.6.zip](dist/pkg_ytproxies-1.0.6.zip) и релиз `1.0.6`.

Повторная установка обновляет пакет (`method="upgrade"`). Сервер обновлений прописан в манифесте пакета и смотрит на [update.xml](update.xml). Схема базы компонента обновляется из `com_ytproxies/admin/sql/updates/mysql`.

Сборка:

```bash
python3 build_package.py
```

Языки админки: русский (ru-RU), белорусский (be-BY), английский (en-GB). Белорусский виден, если в Joomla установлен язык be-BY.

Установка по URL (вкладка «Установить по URL», не страница репозитория):

https://raw.githubusercontent.com/GrafAtRuss/ytproxies/main/dist/pkg_ytproxies-1.0.6.zip

Репозиторий публичный: иначе GitHub отвечает 404 и Joomla не скачивает ни архив, ни update.xml.
