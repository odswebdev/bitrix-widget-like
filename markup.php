<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['like_csrf'])) {
    $_SESSION['like_csrf'] = bin2hex(random_bytes(32));
}

$items = [
    [
        'ID' => 123,
        'TITLE' => 'Запуск нового дизайна',
        'TEXT' => 'Мы обновили интерфейс сайта. Теперь он стал удобнее и быстрее. Оцените изменения и поддержите нас лайком!',
        'LIKE_COUNT' => 0,
    ],
    [
        'ID' => 456,
        'TITLE' => 'Акция: скидки до 50%',
        'TEXT' => 'Только до конца месяца действуют специальные цены на все услуги. Успейте воспользоваться предложением!',
        'LIKE_COUNT' => 12,
    ],
    [
        'ID' => 789,
        'TITLE' => 'Новый сотрудник в команде',
        'TEXT' => 'Добро пожаловать в нашу команду! Мы рады представить нового разработчика, который будет усиливать наш отдел.',
        'LIKE_COUNT' => 3,
    ],
];

$likedItems = isset($_SESSION['liked']) && is_array($_SESSION['liked'])
    ? $_SESSION['liked']
    : [];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Виджет "Лайки"</title>

    <meta
        name="like-csrf"
        content="<?= htmlspecialchars($_SESSION['like_csrf'], ENT_QUOTES, 'UTF-8') ?>"
    >

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            padding: 40px 20px;
            background: #f0f2f5;
            color: #1a1a2e;
        }

        .news-feed {
            max-width: 700px;
            margin: 0 auto;
        }

        .news-feed__title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 30px;
            color: #1a1a2e;
        }

        .news-card {
            background: #ffffff;
            padding: 24px 28px;
            margin-bottom: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            border: 1px solid #e8ecf1;
        }

        .news-card__title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .news-card__text {
            font-size: 14px;
            line-height: 1.6;
            color: #5a5a7a;
            margin-bottom: 16px;
        }

        .news-card__footer {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-top: 14px;
            border-top: 1px solid #eef0f4;
        }

        .like-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 18px;
            background: #f0f2f5;
            border: 1px solid #d0d7de;
            border-radius: 30px;
            cursor: pointer;
            font-size: 14px;
            font-family: inherit;
            font-weight: 500;
            color: #24292f;
            transition: all 0.2s ease;
            user-select: none;
        }

        .like-btn:hover {
            background: #e6e9ed;
            border-color: #b8bfc7;
        }

        .like-btn:active {
            transform: scale(0.96);
        }

        .like-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .like-btn--active {
            background: #fde8ea;
            border-color: #d4a5a9;
            color: #c62828;
        }

        .like-btn__icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
        }

        .like-btn__icon svg {
            width: 20px;
            height: 20px;
        }

        .heart-path {
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            transition: all 0.2s ease;
        }

        .like-btn--active .heart-path {
            fill: currentColor;
        }

        .like-btn__count {
            font-weight: 600;
            min-width: 22px;
            text-align: center;
            font-variant-numeric: tabular-nums;
        }

        .like-btn__label {
            color: #5a5a7a;
            font-weight: 400;
        }

        .like-btn--active .like-btn__label {
            color: #c62828;
        }

        .news-card__id {
            font-size: 12px;
            color: #9aa0a8;
            background: #f0f2f5;
            padding: 2px 10px;
            border-radius: 20px;
        }
    </style>
</head>

<body>

<div class="news-feed">

    <h1 class="news-feed__title">Новости</h1>

    <?php foreach ($items as $item): ?>
        <?php
        $id = (int)$item['ID'];
        $isLiked = isset($likedItems[$id]);
        ?>

        <article class="news-card">

            <h2 class="news-card__title">
                <?= htmlspecialchars($item['TITLE'], ENT_QUOTES, 'UTF-8') ?>
            </h2>

            <p class="news-card__text">
                <?= htmlspecialchars($item['TEXT'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="news-card__footer">

                <button
                    type="button"
                    class="like-btn<?= $isLiked ? ' like-btn--active' : '' ?>"
                    data-id="<?= $id ?>"
                    aria-label="Поставить лайк"
                    aria-pressed="<?= $isLiked ? 'true' : 'false' ?>"
                >
                    <span class="like-btn__icon">
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                            aria-hidden="true"
                        >
                            <path
                                class="heart-path"
                                d="M12 21.35L10.55 20.03C5.4 15.36 2 12.28 2 8.5C2 5.42 4.42 3 7.5 3C9.24 3 10.91 3.81 12 5.09C13.09 3.81 14.76 3 16.5 3C19.58 3 22 5.42 22 8.5C22 12.28 18.6 15.36 13.45 20.04L12 21.35Z"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </span>

                    <span class="like-btn__label">
                        Нравится
                    </span>

                    <span class="like-btn__count">
                        <?= (int)$item['LIKE_COUNT'] ?>
                    </span>
                </button>

                <span class="news-card__id">
                    ID: <?= $id ?>
                </span>

            </div>

        </article>

    <?php endforeach; ?>

</div>

<script src="like.js"></script>

</body>
</html>