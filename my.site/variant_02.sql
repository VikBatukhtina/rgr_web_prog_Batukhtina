-- phpMyAdmin SQL Dump
-- version 5.0.4
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3306
-- Время создания: Дек 08 2026 г., 23:25
-- Версия сервера: 5.7.29
-- Версия PHP: 8.0.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `variant_02`
--

-- --------------------------------------------------------

--
-- Структура таблицы `contacts`
--

CREATE TABLE `contacts` (
  `id` int(11) NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `contacts`
--

INSERT INTO `contacts` (`id`, `name`, `email`, `message`) VALUES
(1, 'Команда проекта', 'team@exampleVik.test', 'Учебный корпус, кабинет 205'),
(2, 'Часы работы', 'info@exampleVik.test', 'Понедельник — пятница, 09:00–16:00');

-- --------------------------------------------------------

--
-- Структура таблицы `news`
--

CREATE TABLE `news` (
  `id` int(11) NOT NULL,
  `title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL,
  `sport` enum('Футбол','Волейбол','Шахматы') COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `news`
--

INSERT INTO `news` (`id`, `title`, `content`, `created_at`, `sport`) VALUES
(1, 'Сборная России выиграла товарищеский матч', 'В Москве завершился матч по футболу. Хозяева победили со счётом 2:1.', '2026-10-14 12:00:00', 'Футбол'),
(2, 'Волейбольный клуб вышел в финал', 'В полуфинале команда обыграла соперников в трёх партиях подряд.', '2026-10-13 15:30:00', 'Волейбол'),
(3, 'Шахматный турнир завершился ничьей', 'Гроссмейстеры согласились на ничью после 40 ходов.', '2026-10-12 18:00:00', 'Шахматы'),
(4, 'Гол в компенсированное время', 'Футболисты вырвали победу на последней минуте матча.', '2026-10-12 18:00:00', 'Футбол'),
(5, 'Новый рекорд по подачам', 'Волейболист установил рекорд турнира по количеству эйсов.', '2026-10-11 10:15:00', 'Волейбол'),
(6, 'Блиц-турнир в выходные', 'В городе пройдёт открытый блиц-турнир по шахматам.', '2026-10-10 09:00:00', 'Шахматы'),
(7, 'Травма ведущего игрока', 'Футбольный клуб подтвердил травму полузащитника.', '2026-10-09 14:20:00', 'Футбол'),
(8, 'Кубок города по волейболу', 'Определились все участники финальной стадии кубка.', '2026-10-08 11:45:00', 'Волейбол'),
(9, 'Шахматная школа открывает набор', 'Начался набор детей в секцию шахмат при спортивной школе.', '2026-10-07 16:00:00', 'Шахматы'),
(10, 'Сборная объявила состав', 'Тренерский штаб назвал список игроков на ближайший матч.', '2026-10-06 13:30:00', 'Футбол'),
(11, 'Пляжный волейбол: итоги этапа', 'Завершился очередной этап соревнований по пляжному волейболу.', '2026-10-05 12:00:00', 'Волейбол'),
(12, 'Карлсен и Непомнящий сыграли вничью в дебюте турнира', 'Партия продолжалась 42 хода и завершилась мирным исходом. Соперники не стали форсировать события в эндшпиле.', '2026-10-12 18:00:00', 'Шахматы');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci DEFAULT 'user',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Виктория', 'viktoria@example.com', '$2y$10$nIzHDE44BfXrGpu2MB6MDOtv1RADgN.r0Uq.s/vP3MahhMZvUuaWq', 'user', '2026-12-08 02:56:57'),
(2, 'Виктория', 'tuyjko92@gmail.com', '$2y$10$GLXihI/iFOtwfzMVGUbtdeIHYTw.qkPlHcX7VckFSmOarAXTupiNu', 'admin', '2026-12-08 23:50:06');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `news`
--
ALTER TABLE `news`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
