# VediSMM для TYPO3

VediSMM для TYPO3 отправляет содержимое страниц в VediSMM как черновики постов. Редакторы могут переиспользовать текст страниц TYPO3 и передавать его в публикационный процесс VediSMM с идемпотентностью по версии страницы.

## Требования

- TYPO3 12.4 LTS или TYPO3 13.
- PHP 8.1 или новее.
- Аккаунт VediSMM и персональный токен со scope `posts:write`, `posts:publish`, `accounts:read`, `groups:read`.

## Установка

1. Соберите или скачайте `vedismm-typo3-1.0.0.zip`.
2. Установите расширение через Extension Manager или Composer как `vedismm/plugin-typo3`.
3. Укажите API base URL `https://vedismm.ru/api/v1`.
4. Сохраните персональный токен в настройках расширения.

Официальный маркетплейс: [TYPO3 Extension Repository](https://extensions.typo3.org/).

## Безопасность

Отправка из backend требует пользователя TYPO3 и CSRF-токена. API-токены исключаются из экспортов site configuration через settings store расширения.
