<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

header('Content-Type: application/json; charset=utf-8');

function sendJson(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson([
        'success' => false,
        'message' => 'POST only',
    ], 405);
}

if (!CModule::IncludeModule('iblock')) {
    sendJson([
        'success' => false,
        'message' => 'Iblock module is not available',
    ], 500);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/*
 * Для AJAX-запроса проверяем заголовок как дополнительную защиту.
 * Основная защита от CSRF — токен из сессии.
 */
if (
    !isset($_SERVER['HTTP_X_REQUESTED_WITH']) ||
    $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest'
) {
    sendJson([
        'success' => false,
        'message' => 'AJAX request required',
    ], 403);
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id < 1) {
    sendJson([
        'success' => false,
        'message' => 'Invalid element ID',
    ], 400);
}

$action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';

if (!in_array($action, ['like', 'unlike'], true)) {
    sendJson([
        'success' => false,
        'message' => 'Invalid action',
    ], 400);
}

/*
 * Создаём CSRF-токен один раз на сессию.
 */
if (empty($_SESSION['like_csrf'])) {
    $_SESSION['like_csrf'] = bin2hex(random_bytes(32));
}

$csrf = isset($_POST['csrf']) ? (string)$_POST['csrf'] : '';

if (
    $csrf === '' ||
    !hash_equals($_SESSION['like_csrf'], $csrf)
) {
    sendJson([
        'success' => false,
        'message' => 'Invalid CSRF token',
    ], 403);
}

$element = CIBlockElement::GetList(
    [],
    ['ID' => $id],
    false,
    false,
    [
        'ID',
        'IBLOCK_ID',
        'PROPERTY_LIKE_COUNT',
    ]
)->Fetch();

if (!$element) {
    sendJson([
        'success' => false,
        'message' => 'Element not found',
    ], 404);
}

$likedItems = isset($_SESSION['liked']) && is_array($_SESSION['liked'])
    ? $_SESSION['liked']
    : [];

$isLiked = isset($likedItems[$id]);

$currentCount = isset($element['PROPERTY_LIKE_COUNT_VALUE'])
    ? (int)$element['PROPERTY_LIKE_COUNT_VALUE']
    : 0;

if ($currentCount < 0) {
    $currentCount = 0;
}

if ($action === 'like') {
    if ($isLiked) {
        sendJson([
            'success' => true,
            'count' => $currentCount,
            'liked' => true,
        ]);
    }

    $newCount = $currentCount + 1;

    $result = CIBlockElement::SetPropertyValuesEx(
        $id,
        $element['IBLOCK_ID'],
        [
            'LIKE_COUNT' => $newCount,
        ]
    );

    if ($result === false) {
        sendJson([
            'success' => false,
            'message' => 'Failed to save like',
        ], 500);
    }

    $_SESSION['liked'][$id] = true;

    sendJson([
        'success' => true,
        'count' => $newCount,
        'liked' => true,
    ]);
}

if (!$isLiked) {
    sendJson([
        'success' => true,
        'count' => $currentCount,
        'liked' => false,
    ]);
}

$newCount = max(0, $currentCount - 1);

$result = CIBlockElement::SetPropertyValuesEx(
    $id,
    $element['IBLOCK_ID'],
    [
        'LIKE_COUNT' => $newCount,
    ]
);

if ($result === false) {
    sendJson([
        'success' => false,
        'message' => 'Failed to remove like',
    ], 500);
}

unset($_SESSION['liked'][$id]);

sendJson([
    'success' => true,
    'count' => $newCount,
    'liked' => false,
]);