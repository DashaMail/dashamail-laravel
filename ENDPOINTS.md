# DashaMail REST API v2 · 177 операций

| HTTP | Путь | Метод клиента | Операция |
| --- | --- | --- | --- |
| GET | `/lists` | `getLists` | Список адресных баз |
| POST | `/lists` | `createList` | Создать адресную базу |
| GET | `/lists/{list_id}` | `getList` | Одна адресная база |
| PUT | `/lists/{list_id}` | `updateList` | Изменить адресную базу |
| DELETE | `/lists/{list_id}` | `deleteList` | Удалить адресную базу |
| GET | `/lists/{list_id}/members` | `getMembers` | Подписчики базы |
| POST | `/lists/{list_id}/members` | `addMember` | Добавить подписчика |
| POST | `/lists/{list_id}/members/batch` | `addMembersBatch` | Добавить подписчиков пакетом |
| POST | `/lists/{list_id}/members/import` | `importMembers` | Импортировать подписчиков из файла |
| GET | `/lists/{list_id}/members/import` | `getImportResult` | Результат последнего импорта |
| GET | `/lists/{list_id}/import-history` | `getImportHistory` | История импортов |
| GET | `/lists/{list_id}/members/{email}` | `getMember` | Один подписчик |
| PUT | `/lists/{list_id}/members/{email}` | `updateMember` | Изменить подписчика |
| DELETE | `/lists/{list_id}/members/{email}` | `deleteMember` | Удалить подписчика |
| GET | `/members` | `findMember` | Найти адрес по всему аккаунту |
| POST | `/lists/{list_id}/members/{email}/unsubscribe` | `unsubscribeMember` | Отписать подписчика |
| POST | `/lists/{list_id}/members/{email}/move` | `moveMember` | Перенести подписчика в другую базу |
| POST | `/lists/{list_id}/members/{email}/copy` | `copyMember` | Скопировать подписчика в другую базу |
| GET | `/lists/{list_id}/members/{email}/activity` | `memberActivity` | История действий подписчика |
| GET | `/lists/{list_id}/last-status` | `lastStatus` | Текущий статус адреса |
| GET | `/lists/{list_id}/check-email` | `checkEmail` | Проверить адрес перед подпиской |
| POST | `/lists/{list_id}/clean` | `cleanList` | Очистить базу |
| GET | `/lists/{list_id}/unsubscribed` | `getUnsubscribed` | Отписавшиеся |
| GET | `/lists/{list_id}/complaints` | `getComplaints` | Жалобы на спам |
| POST | `/lists/{list_id}/fields` | `addField` | Добавить дополнительное поле |
| PUT | `/lists/{list_id}/fields/{merge_id}` | `updateField` | Изменить дополнительное поле |
| DELETE | `/lists/{list_id}/fields/{merge_id}` | `deleteField` | Удалить дополнительное поле |
| GET | `/segments` | `getSegments` | Список сегментов |
| POST | `/segments` | `createSegment` | Создать сегмент |
| GET | `/segments/{segment_id}` | `getSegment` | Один сегмент |
| PUT | `/segments/{segment_id}` | `updateSegment` | Изменить сегмент |
| DELETE | `/segments/{segment_id}` | `deleteSegment` | Удалить сегмент |
| POST | `/segments/count` | `countSegment` | Размер сегмента |
| GET | `/segments/fields` | `segmentFields` | Справочник условий |
| GET | `/campaigns` | `getCampaigns` | Список рассылок |
| POST | `/campaigns` | `createCampaign` | Создать рассылку |
| GET | `/campaigns/{campaign_id}` | `getCampaign` | Одна рассылка |
| PUT | `/campaigns/{campaign_id}` | `updateCampaign` | Изменить и запустить рассылку |
| DELETE | `/campaigns/{campaign_id}` | `deleteCampaign` | Удалить рассылку |
| POST | `/campaigns/{campaign_id}/copy` | `copyCampaign` | Скопировать рассылку |
| POST | `/campaigns/{campaign_id}/pause` | `pauseCampaign` | Поставить отправку на паузу |
| POST | `/campaigns/{campaign_id}/resume` | `resumeCampaign` | Возобновить отправку |
| POST | `/campaigns/{campaign_id}/schedule` | `scheduleCampaign` | Запланировать отправку |
| POST | `/campaigns/{campaign_id}/send` | `sendCampaign` | Отправить сейчас |
| POST | `/campaigns/{campaign_id}/unschedule` | `unscheduleCampaign` | Снять с расписания |
| POST | `/campaigns/{campaign_id}/ab` | `createAb` | Сделать из черновика A/B-тест |
| GET | `/campaigns/{campaign_id}/ab` | `getAb` | A/B-тест рассылки |
| PUT | `/campaigns/{campaign_id}/ab` | `updateAb` | Изменить A/B-тест |
| DELETE | `/campaigns/{campaign_id}/ab` | `deleteAb` | Разобрать A/B-тест |
| POST | `/campaigns/{campaign_id}/ab/winner` | `abWinner` | Выбрать победителя A/B-теста |
| DELETE | `/campaigns/{campaign_id}/ab/winner` | `cancelAbWinner` | Отменить выбор победителя |
| POST | `/campaigns/{campaign_id}/test` | `testCampaign` | Отправить тестовое письмо |
| GET | `/campaigns/{campaign_id}/preview` | `previewCampaign` | Ссылка на просмотр письма |
| GET | `/campaigns/{campaign_id}/estimate` | `estimateCampaign` | Сколько писем уйдёт |
| POST | `/campaigns/{campaign_id}/resend` | `resendCampaign` | Переотправить неоткрывшим |
| GET | `/campaigns/{campaign_id}/attachments` | `getAttachments` | Вложения рассылки |
| POST | `/campaigns/{campaign_id}/attachments` | `addAttachment` | Приложить файл |
| DELETE | `/campaigns/{campaign_id}/attachments/{id}` | `deleteAttachment` | Удалить вложение |
| GET | `/campaigns/folders` | `getFolders` | Папки рассылок |
| POST | `/campaigns/{campaign_id}/move` | `moveCampaign` | Переместить рассылку в папку |
| GET | `/automations/events` | `automationEvents` | Справочник событий запуска |
| GET | `/automations` | `getAutomations` | Список автоматизаций |
| POST | `/automations` | `createAutomation` | Создать автоматизацию |
| PUT | `/automations/{campaign_id}` | `updateAutomation` | Изменить автоматизацию |
| DELETE | `/automations/{campaign_id}` | `deleteAutomation` | Удалить автоматизацию |
| POST | `/automations/{campaign_id}/trigger` | `triggerAutomation` | Запустить автоматизацию вручную |
| GET | `/workflows` | `getWorkflows` | Сценарии конструктора |
| GET | `/workflows/{workflow_id}` | `getWorkflow` | Один сценарий |
| DELETE | `/workflows/{workflow_id}` | `deleteWorkflow` | Удалить сценарий |
| POST | `/workflows/{workflow_id}/copy` | `copyAutomation` | Скопировать сценарий |
| GET | `/templates` | `getTemplates` | HTML-шаблоны |
| POST | `/templates` | `createTemplate` | Сохранить шаблон |
| GET | `/templates/{id}` | `getTemplate` | Один HTML-шаблон |
| PUT | `/templates/{id}` | `updateTemplate` | Изменить шаблон |
| DELETE | `/templates/{id}` | `deleteTemplate` | Удалить шаблон |
| GET | `/templates/saved` | `getSavedTemplates` | Сохранённые рассылки |
| POST | `/templates/saved` | `createSavedTemplate` | Создать шаблон в кабинете |
| GET | `/templates/saved/{id}` | `getSavedTemplate` | Один шаблон из кабинета |
| PUT | `/templates/saved/{id}` | `updateSavedTemplate` | Изменить шаблон в кабинете |
| GET | `/reports/{campaign_id}/summary` | `reportSummary` | Сводка по рассылке |
| GET | `/reports/{campaign_id}/timeline` | `reportTimeline` | Динамика по времени |
| GET | `/reports/{campaign_id}/variants` | `reportAb` | Результаты A/B-теста |
| POST | `/reports/compare` | `reportCompare` | Сравнение периодов |
| GET | `/reports/{campaign_id}/{metric}` | `reportLists` | Списки получателей по событию |
| GET | `/reports/{campaign_id}/events` | `reportEvents` | Лента событий |
| GET | `/reports/{campaign_id}/clickstat` | `reportClickstat` | Клики по ссылкам |
| GET | `/reports/{campaign_id}/userclicks` | `reportUserclicks` | Кто кликнул по ссылке |
| GET | `/reports/{campaign_id}/bouncestat` | `reportBouncestat` | Возвраты по кодам |
| GET | `/reports/{campaign_id}/domains` | `reportDomains` | Показатели по доменам |
| GET | `/reports/{campaign_id}/geo` | `reportGeo` | География открытий |
| GET | `/reports/{campaign_id}/clients` | `reportClients` | Почтовые клиенты и устройства |
| GET | `/reports/{campaign_id}/codes` | `reportCodes` | Коды подтверждения |
| POST | `/transactional/messages` | `sendMessage` | Отправить письмо |
| GET | `/transactional/messages/{transaction_id}` | `checkMessage` | Статус письма |
| GET | `/transactional/log` | `getLog` | Журнал отправок |
| GET | `/transactional/stats` | `getStats` | Статистика отправок |
| GET | `/account/balance` | `getBalance` | Баланс и лимиты |
| GET | `/account/senders` | `getSenders` | Подтверждённые отправители |
| POST | `/account/senders/confirm` | `confirmSender` | Отправить письмо подтверждения |
| GET | `/account/domains` | `getDomains` | Домены отправки |
| POST | `/account/domains` | `addDomain` | Добавить домен |
| GET | `/account/domains/check` | `checkDomains` | Проверить DNS доменов |
| DELETE | `/account/domains/{domain}` | `deleteDomain` | Удалить домен |
| GET | `/account/webhooks` | `getWebhooks` | Webhooks массовых рассылок |
| POST | `/account/webhooks` | `addWebhooks` | Настроить webhooks массовых рассылок |
| DELETE | `/account/webhooks/{event_name}` | `deleteWebhook` | Удалить webhook |
| GET | `/account/webhooks/transactional` | `getTrWebhooks` | Webhooks транзакционных писем |
| POST | `/account/webhooks/transactional` | `addTrWebhooks` | Настроить webhooks транзакционных писем |
| DELETE | `/account/webhooks/transactional/{event_name}` | `deleteTrWebhook` | Удалить webhook транзакционных писем |
| GET | `/dialogs` | `getDialogs` | Список диалогов |
| GET | `/dialogs/{dialog_id}` | `getDialog` | Один диалог |
| GET | `/dialogs/{dialog_id}/messages` | `getDialogMessages` | Переписка диалога |
| POST | `/dialogs/{dialog_id}/reply` | `replyDialog` | Ответить подписчику |
| POST | `/dialogs/{dialog_id}/read` | `readDialog` | Пометить прочитанным |
| POST | `/dialogs/{dialog_id}/unread` | `unreadDialog` | Пометить непрочитанным |
| POST | `/dialogs/{dialog_id}/close` | `closeDialog` | Закрыть диалог |
| POST | `/dialogs/{dialog_id}/open` | `openDialog` | Открыть диалог |
| GET | `/dialogs/unread-count` | `dialogsUnreadCount` | Сколько непрочитанного |
| GET | `/dialogs/attachments/{attachment_id}` | `getDialogAttachment` | Ссылка на вложение |
| GET | `/router/domains` | `listDomains` | Домены приёма |
| POST | `/router/domains` | `createDomain` | Подключить свой домен |
| POST | `/router/domains/{domain_id}/verify` | `verifyDomain` | Проверить MX-запись |
| DELETE | `/router/domains/{domain_id}` | `deleteDomainRouter` | Удалить домен приёма |
| GET | `/router/domains/mx` | `mxInstructions` | Что прописать в DNS |
| GET | `/router/routes` | `listRoutes` | Список маршрутов |
| POST | `/router/routes` | `createRoute` | Создать маршрут |
| GET | `/router/routes/{route_id}` | `getRoute` | Один маршрут |
| PUT | `/router/routes/{route_id}` | `updateRoute` | Изменить маршрут |
| DELETE | `/router/routes/{route_id}` | `deleteRoute` | Удалить маршрут |
| POST | `/router/routes/{route_id}/rekey` | `rekeyRoute` | Перевыпустить ключ подписи |
| POST | `/router/routes/reorder` | `reorderRoutes` | Изменить порядок маршрутов |
| GET | `/router/messages` | `listMessages` | Сохранённые письма |
| GET | `/router/messages/{message_id}` | `getMessage` | Одно письмо |
| DELETE | `/router/messages/{message_id}` | `deleteMessage` | Удалить письмо |
| GET | `/router/messages/{message_id}/attachments/{attachment_id}` | `getAttachment` | Вложение письма |
| GET | `/router/deliveries` | `listDeliveries` | Журнал доставок webhook |
| GET | `/router/deliveries/{delivery_id}` | `getDelivery` | Одна доставка |
| GET | `/router/settings` | `getRouterSettings` | Настройки обработки |
| PUT | `/router/settings` | `updateRouterSettings` | Изменить настройки |
| POST | `/images/optimize` | `optimizeImage` | Оптимизировать изображение |
| GET | `/sites` | `sitesList` | Список сайтов |
| POST | `/sites` | `siteCreate` | Подключить сайт |
| GET | `/sites/{site_id}` | `siteGet` | Один сайт |
| PUT | `/sites/{site_id}` | `siteUpdate` | Изменить сайт |
| GET | `/sites/{site_id}/install` | `siteInstall` | Код установки и его состояние |
| GET | `/sites/{site_id}/domains` | `siteDomains` | Домены сайта |
| POST | `/sites/{site_id}/domains` | `siteDomainAdd` | Добавить домен сайта |
| DELETE | `/sites/{site_id}/domains/{domain}` | `siteDomainDelete` | Удалить домен сайта |
| GET | `/sites/{site_id}/fields` | `siteFields` | Поля посетителя |
| GET | `/sites/plan` | `sitesPlan` | Тариф и расход |
| GET | `/sites/{site_id}/widgets` | `siteWidgets` | Виджеты сайта |
| GET | `/sites/{site_id}/widgets/{widget_id}` | `widgetGet` | Один виджет |
| POST | `/sites/{site_id}/widgets/{widget_id}/enable` | `widgetEnable` | Включить виджет |
| POST | `/sites/{site_id}/widgets/{widget_id}/disable` | `widgetDisable` | Выключить виджет |
| GET | `/sites/{site_id}/stats` | `siteStats` | Статистика сайта |
| GET | `/sites/{site_id}/stats/widgets` | `siteStatsWidgets` | Статистика по виджетам |
| GET | `/sites/{site_id}/stats/funnel` | `siteFunnel` | Воронка сайта |
| GET | `/sites/{site_id}/tests` | `siteTests` | A/B-тесты сайта |
| GET | `/sites/{site_id}/tests/stats` | `siteTestsStats` | Итоги A/B-тестов |
| GET | `/sites/{site_id}/leads` | `siteLeads` | Заявки сайта |
| GET | `/sites/{site_id}/leads/{lead_id}` | `leadGet` | Одна заявка |
| POST | `/sites/{site_id}/leads/{lead_id}/retry` | `leadRetry` | Повторить доставку заявки |
| GET | `/sites/{site_id}/visitors` | `siteVisitors` | Посетители сайта |
| GET | `/sites/{site_id}/visitors/{visitor_id}` | `visitorGet` | Карточка посетителя |
| GET | `/sites/{site_id}/visitors/{visitor_id}/leads` | `visitorLeads` | Заявки посетителя |
| GET | `/sites/{site_id}/webhooks` | `siteWebhooks` | Вебхуки на заявку |
| POST | `/sites/{site_id}/webhooks` | `siteWebhookCreate` | Поставить вебхук на заявку |
| DELETE | `/sites/{site_id}/webhooks/{webhook_id}` | `siteWebhookDelete` | Снять вебхук |
| GET | `/sites/{site_id}/feeds` | `siteFeeds` | Товарные каталоги |
| POST | `/sites/{site_id}/feeds` | `feedCreate` | Подключить каталог |
| GET | `/sites/{site_id}/feeds/{feed_id}` | `feedGet` | Один каталог |
| PUT | `/sites/{site_id}/feeds/{feed_id}` | `feedUpdate` | Изменить каталог |
| DELETE | `/sites/{site_id}/feeds/{feed_id}` | `feedDelete` | Отключить каталог |
| GET | `/sites/{site_id}/feeds/{feed_id}/items` | `feedItems` | Ассортимент каталога |
| GET | `/sites/{site_id}/events` | `siteEvents` | События сайта |
| GET | `/sites/{site_id}/events/log` | `siteEventsLog` | Журнал событий |
| GET | `/sites/{site_id}/push` | `sitePush` | Веб-пуш сайта |
