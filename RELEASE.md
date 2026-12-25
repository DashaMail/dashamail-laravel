# Выпуск DashaMail Laravel SDK 1.0.0

Единственный автор и правообладатель пакета — DashaMail. В публикуемый репозиторий входит содержимое каталога `dashamail-laravel` вместе со скрытыми файлами (`.github`, `.gitattributes`, `.gitignore`). Каталог `verification` относится к комплекту проверки и в репозиторий не переносится.

Composer определяет версию пакета по тегу `v1.0.0`; поле `version` в `composer.json` намеренно не задаётся.

## Проверки перед тегом

```sh
composer validate --strict
composer update --prefer-dist --no-interaction
composer audit --locked
composer test
python3 scripts/generate.py --check
```

Дополнительно можно проверить свежую выгрузку OpenAPI, не меняя исходники:

```sh
curl -fsSL https://dashamail.ru/api/collections/dashamail-api-v2.openapi.json -o ../rest-v2.json
python3 scripts/generate.py --source ../rest-v2.json --check
python3 scripts/verify_contract.py ../rest-v2.json
```

Перед тегом должны пройти:

1. Матрица `.github/workflows/ci.yml`: PHP 8.2–8.5 и Laravel 12–13 на Linux, macOS и Windows.
2. Автономные тесты и контрактная проверка всех 177 операций.
3. Проверка установки в отдельном Laravel-приложении: регистрация провайдера и фасада, отправка через `Mail`, вебхук, публикация конфигурации.
4. Для вебхуков — приём на HTTPS-стенде с общим кэшем и очередью. При проверке реальной отправки используйте только согласованный адрес отправителя и тестового получателя.
5. `composer archive --format=zip` должен содержать исходники, лицензию, `AUTHORS`, README/ENDPOINTS и не содержать `tests`, `scripts`, `spec`, `.github`, `vendor` и логов.

## Публикация

```sh
git tag -a v1.0.0 -m "DashaMail Laravel SDK 1.0.0"
git push origin v1.0.0
```

После этого подключите публичный репозиторий DashaMail в Packagist, дождитесь сборки пакета `dashamail/dashamail-laravel` и проверьте установку в чистом приложении:

```sh
composer require dashamail/dashamail-laravel:^1.0
```

Публикация в Packagist, доступ к репозиторию и выпуск тега выполняются владельцем организации DashaMail.
