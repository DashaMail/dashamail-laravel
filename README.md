# DashaMail для Laravel

Пакет подключает DashaMail к Laravel Mail и даёт доступ к 177 операциям REST API v2. Для транзакционных событий можно включить отдельный маршрут вебхуков. [Все методы](ENDPOINTS.md) · [Документация DashaMail](https://dashamail.ru/api/)

## Установка

Laravel 12 требует PHP 8.2+, Laravel 13 — PHP 8.3+. Зависимости и расширения PHP перечислены в composer.json. Установите пакет через Composer: `composer require dashamail/dashamail-laravel:^1.0`. Установка локальной копии описана в [RELEASE.md](RELEASE.md).

Laravel обнаруживает провайдер и фасад автоматически. По желанию опубликуйте конфигурацию командой `php artisan vendor:publish --tag=dashamail-config`.

В массив `mailers` файла `config/mail.php` добавьте

```php
'dashamail' => ['transport' => 'dashamail'],
```

Заполните переменные окружения. Укажите ключ с правами на необходимые операции и подтверждённый адрес отправителя.

```dotenv
MAIL_MAILER=dashamail
MAIL_FROM_ADDRESS=notifications@example.org
MAIL_FROM_NAME="Магазин"
DASHAMAIL_API_KEY=
DASHAMAIL_TIMEOUT=30
DASHAMAIL_CONNECT_TIMEOUT=8
DASHAMAIL_READ_RETRIES=0
```

После изменения настроек обновите кэш конфигурации и перезапустите обработчики очереди. Для отдельного почтового профиля можно задать свой `key` в mailer. Для другого аккаунта вызовите `app(\DashaMail\Laravel\DashaMailClient::class)->withKey($token)`. Получайте клиент из контейнера внутри задания. Передавайте в очередь только данные, необходимые для работы задания.

## Отправка через Mail

```php
use Illuminate\Support\Facades\Mail;

$sent = Mail::mailer('dashamail')->html('<h1>Заказ принят</h1>', function ($mail) {
    $mail->to('reader@example.org')->subject('Заказ № 42')
        ->replyTo('support@example.org')
        ->attachData("42\n", 'order.txt', ['mime' => 'text/plain']);
});
$transactionId = $sent?->getMessageId();
```

Поддерживаются Mailable, Mail::raw, HTML и текст, Cc, Bcc, Reply-To, обычные вложения и встроенные изображения. Используйте один From и как минимум одного получателя To. Суммарный размер вложений до Base64 ограничен 5 МиБ. Для inline разрешены PNG, GIF и JPEG. Для очереди создайте собственный Mailable, вызовите `Mail::to($recipient)->queue(new Receipt($orderId))` и запустите worker.

## Клиент REST API v2

```php
use DashaMail\Laravel\Facades\DashaMail;
use DashaMail\Laravel\Exceptions\ApiException;

try {
    $page = DashaMail::getLists(['limit' => 20, 'offset' => 0]);
    $lists = $page->data;
} catch (ApiException $error) {
    // Здесь доступны $error->status и $error->apiCode.
    throw $error;
}
```

Идентификаторы пути передавайте по порядку, затем массив параметров из контракта. Имена полей совпадают с REST v2. null пропускается. Для флагов присутствия передавайте 1 или опускайте параметр. Клиент сериализует массивы в полях batch, headers, attachments и inline. Проверьте частичный результат импорта даже при успешном HTTP-статусе.

```php
use DashaMail\Laravel\DashaMailClient;

$client = app(DashaMailClient::class);
$result = $client->addMembersBatch($listId, ['batch' => $rows]);
$accepted = $result->acceptedMembers();
$counts = $result->rejectionCounts();
```

```php
use DashaMail\Laravel\Facades\DashaMail;
use Illuminate\Support\Str;

$id = (string) Str::uuid();
$receipt = DashaMail::send([
    'from_email' => 'notifications@example.org',
    'to' => 'reader@example.org',
    'subject' => 'Чек',
    'message' => '<p>Оплата получена</p>',
    'message_id' => $id,
]);
$transactionId = $receipt->transactionId();
```

Сохраните идентификатор до отправки. Для подтверждения доставки позднее вызовите `DashaMail::checkMessage($transactionId)` или `DashaMail::getLog(['message_id' => $id])`. В первые секунды статус может вернуть 404 с кодом 4, пока журнал обновляется. Повторите чтение позже. При таймауте POST проверьте журнал до повторной отправки. Повтор Laravel-задания может привести к дублю.

- `sendBatch($messages)` выполняет отдельный запрос для каждого письма. По исходным ключам возвращаются объекты Response или исключения. Проверяйте каждый элемент.
- `sendWithTemplate($id, ['name' => 'Анна'], $message)` загружает HTML шаблона и подставляет экранированный текст в `{{name}}`. Используйте подстановку в текстовых узлах HTML.
- `optimizeFile($bytes, 'logo.png', ['response' => 'binary'])` отправляет байты файла через multipart. Проверьте contentType перед сохранением data.
- `importMembersFile($listId, $bytes, 'subscribers.csv', ['email' => 0, 'type' => 'csv'])` отправляет локальный файл импорта в multipart-поле `import-file`.
- `siteLeads(..., ['format' => 'csv'])` и `siteVisitors(..., ['format' => 'csv'])` при ответе `text/csv` возвращают исходную CSV-строку в `data`; проверяйте `contentType`.
- Ответ содержит status, data, meta и raw. В ApiException доступны status, apiCode, retryAfter и requiredScope. Для сетевой ошибки используется ConnectionException, для неверного ответа InvalidResponse из пространства DashaMail\Laravel\Exceptions. Через Mail исходная причина доступна в getPrevious() у TransportException.
- `read_retries` разрешает до трёх повторов GET. Автоповторы записи отключены. Исключайте токены, адреса и тела запросов и ответов из журналов и панелей отладки.

## Транзакционные вебхуки

Маршрут по умолчанию выключен. Для включения укажите в DashaMail HTTPS-адрес приложения с путём /webhooks/dashamail. Заполните отдельный ключ вебхука и выберите общее кэш-хранилище с атомарными блокировками.

```dotenv
DASHAMAIL_WEBHOOK_ENABLED=true
DASHAMAIL_WEBHOOK_KEY=
DASHAMAIL_WEBHOOK_CACHE=redis
DASHAMAIL_WEBHOOK_QUEUE=webhooks
```

Обновите config:cache и route:cache. Для асинхронной обработки задайте подключение очереди, APP_KEY и запустите `php artisan queue:work --queue=webhooks`. Без настройки очереди обработка синхронная. При ротации временно задайте предыдущий ключ в конфигурации. Обработчик принимает POST с полями формы или JSON. Ответ 200 означает обработку или повтор, 202 — постановку в очередь, 401 — неверную подпись, 413 — превышение лимита тела, 422 — ошибку полей, 503 — отсутствие ключа.

```php
use DashaMail\Laravel\Webhooks\Events\MessageDelivered;
use Illuminate\Support\Facades\Event;

Event::listen(MessageDelivered::class, function (MessageDelivered $event) {
    // Сохраните $event->eventId в уникальном поле таблицы обработанных событий.
});
```

Пакет создаёт общее событие WebhookReceived и отдельные события из src/Webhooks/Events. Проверка secret охватывает адрес и message_id. Тип события, время и ссылка в подпись не входят. Перед критическими действиями сверьте статус с REST API. Настройте middleware для ограничения запросов и HTTPS. Маркер хранится сутки по умолчанию и записывается после успешного вызова слушателей. При сбое слушатель может выполниться снова. Проектируйте его с учётом повторных событий.

## Тесты приложения

```php
use DashaMail\Laravel\Facades\DashaMail;
use Illuminate\Support\Facades\Mail;

$fake = DashaMail::fake();
Mail::mailer('dashamail')->raw('Тест', fn ($mail) => $mail->to('reader@example.org'));
$fake->assertSentTo('reader@example.org');
$fake->assertSentCount(1);
```

Подмена действует в текущем контейнере. Для ответа на конкретный запрос используйте `$fake->respond('get-lists', new \DashaMail\Laravel\Api\Response([]))`. Тесты пакета выполняются автономно.

Лицензия MIT. Разработчик — DashaMail.
