<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Russian language strings for mod_contester.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Plugin metadata & module strings.
$string['modulename'] = 'Контестер';
$string['modulenameplural'] = 'Контестеры';
$string['modulename_help'] = 'Модуль Контестер предназначен для проведения соревнований и практических занятий по программированию с автоматической проверкой решений через bridge-moodle.';
$string['pluginname'] = 'Контестер';
$string['pluginadministration'] = 'Управление контестером';
$string['contester'] = 'Контестер';
$string['contesterfieldset'] = 'Настройки контестера';
$string['contestername'] = 'Название контестера';
$string['contestername_help'] = 'Отображаемое название элемента курса «Контестер».';
$string['nocontesters'] = 'Нет контестеров';

// Capabilities.
$string['contester:addinstance'] = 'Добавлять новый контестер';
$string['contester:myaddinstance'] = 'Добавлять контестер на главную страницу';
$string['contester:view'] = 'Просматривать контестер и условия задач';
$string['contester:submit'] = 'Отправлять решения';
$string['contester:viewallsolutions'] = 'Просматривать решения всех участников и артефакты тестирования';
$string['contester:manageproblems'] = 'Управлять списком задач и настройками контеста';
$string['contester:rejudge'] = 'Запускать перепроверку и пересчитывать оценки';
$string['contester:editproblems'] = 'Редактировать банк задач, теги и смотреть статус bridge';

// Navigation & common labels.
$string['nav_problems'] = 'Задачи';
$string['nav_rejudge'] = 'Перепроверка';
$string['bridge_status'] = 'Статус bridge';
$string['action'] = 'Действие';
$string['addtags'] = 'Добавить теги';
$string['all'] = 'Все';
$string['alltags'] = 'Все теги';
$string['attempt'] = 'Попытка';
$string['available'] = 'Доступен';
$string['availableproblems'] = 'Доступные задачи';
$string['artifactsource'] = 'Источник артефакта';
$string['backend_ref'] = 'URL задачи в backend';
$string['backend_revision'] = 'Ревизия';
$string['checkermsg'] = 'Сообщение чекера';
$string['chooselanguage'] = 'Выберите язык';
$string['chooseproblem'] = 'Выберите задачу';
$string['code'] = 'Код';
$string['compiled'] = 'Компиляция';
$string['compilestderr'] = 'Stderr компилятора';
$string['compilestdout'] = 'Stdout компилятора';
$string['consoleio'] = 'Консольный ввод/вывод (stdin/stdout)';
$string['consoleioshort'] = 'консольный';
$string['contestsettings'] = 'Настройки контеста';
$string['createnewtag'] = 'Создать новые теги';
$string['createnewtag_help'] = 'Названия тегов через запятую';
$string['datefrom'] = 'С';
$string['dbid'] = 'dbid';
$string['defintoupload'] = 'Пакет задачи (.zip)';
$string['deletedcontest'] = '[удалённый контест]';
$string['deletedproblem'] = '[удалённая задача]';
$string['deltags'] = 'Удалить теги';
$string['description'] = 'Условие';
$string['details'] = 'Подробности';
$string['digest'] = 'SHA-256 дайджест';
$string['download'] = 'Скачать';
$string['downloadarchive'] = 'Скачать ZIP-архив';
$string['downloadarchivefs2'] = 'Открыть архив в /fs2';
$string['downloadcompiled'] = 'Скачать бинарник';
$string['downloadsource'] = 'Скачать исходник';
$string['exitcode'] = 'Код возврата';
$string['expectedanswer'] = 'Ответ жюри';
$string['fetchedat'] = 'Получено';
$string['fileio'] = 'Файловый ввод/вывод (input.txt/output.txt)';
$string['fileioshort'] = 'input.txt/output.txt';
$string['find'] = 'Найти';
$string['grademode'] = 'Режим оценивания';
$string['grademode_attempt_decay'] = 'Убывающий балл за попытки (классический)';
$string['grademode_best_ratio'] = 'Лучшая доля пройденных тестов';
$string['grademode_solved_count'] = 'Количество решённых задач';
$string['gradesrecalculated'] = 'Оценки успешно пересчитаны.';
$string['group'] = 'Группа';
$string['id'] = 'ID';
$string['input'] = 'Вход';
$string['inputformat'] = 'Формат входных данных';
$string['iomethod'] = 'Доступные варианты ввода/вывода:';
$string['iomethodshort'] = 'Ввод/вывод';
$string['journal'] = 'Журнал';
$string['lang'] = 'Язык';
$string['legacyproblem'] = 'legacy';
$string['limit'] = 'Лимит (0 = по умолчанию)';
$string['linkandsync'] = 'Привязать и синхронизировать задачу из bridge';
$string['manageproblems'] = 'Управление задачами контеста';
$string['memory'] = 'Память';
$string['memorylimit'] = 'Ограничение памяти';
$string['memorylimit_bytes'] = 'Ограничение памяти (байт)';
$string['mode_both'] = 'Файловый или консольный (выбирается при отправке решения)';
$string['mode_console'] = 'Консольный (stdin/stdout)';
$string['mode_file'] = 'Файловый (из input.txt в output.txt)';
$string['mysolutions'] = 'Мои решения';
$string['name'] = 'Название';
$string['nocorrectsolutions'] = 'Нет ни одного верного решения. Может быть, ваше будет первым?';
$string['nolanguagesavailable'] = 'Сейчас нет доступных языков на активных тестирующих модулях.';
$string['nomodules'] = 'Bridge не вернул ни одного модуля.';
$string['nonutf8warning'] = 'Исходный код содержит байты вне UTF-8; некорректные последовательности показаны символом замены.';
$string['noproblems'] = 'Нет задач для отображения.';
$string['nosolutions'] = 'Решений не найдено.';
$string['notags'] = 'Тегов нет.';
$string['notsubmitted'] = 'Не сдано';
$string['number'] = '№';
$string['numchecked'] = 'проверено';
$string['numinqueue'] = 'Количество решений в очереди';
$string['oftask'] = 'задачи';
$string['onlineinvokers'] = 'Онлайн-инвокеры';
$string['open'] = 'Открыть';
$string['outof'] = 'из';
$string['output'] = 'Выход';
$string['outputformat'] = 'Формат выходных данных';
$string['passed'] = 'Тестов пройдено';
$string['points'] = 'Баллы';
$string['prlanguage'] = 'Язык программирования';
$string['problem'] = 'Задача';
$string['problem_slug'] = 'Slug задачи';
$string['problemdetails'] = 'Редактировать';
$string['problemlist'] = 'Список задач';
$string['problemname'] = 'Название задачи';
$string['problems'] = 'Задачи';
$string['problemspreview'] = 'Предпросмотр условий задач';
$string['problemspreviewall'] = 'Тексты задач';
$string['problemstatement'] = 'Условие задачи';
$string['problemstodelete'] = 'Отметьте задачи, которые нужно удалить';
$string['processed'] = 'Время обработки';
$string['recalcgrades'] = 'Пересчитать оценки';
$string['refresh'] = 'Обновить';
$string['rejudge'] = 'Перепроверка';
$string['rejudgecontest'] = 'Перепроверить весь контест';
$string['rejudgeproblem'] = 'Перепроверить задачу';
$string['rejudgescope'] = 'Область перепроверки';
$string['rejudgesinglesubmit'] = 'Перепроверить одно решение';
$string['rejudgesummary'] = 'Итог перепроверки: запрошено {$a->requested}, отправлено {$a->submitted}, пропущено {$a->skipped}, ошибок {$a->failed}.';
$string['remove'] = 'Удалить';
$string['result'] = 'Результат';
$string['samples'] = 'Примеры';
$string['save'] = 'Сохранить изменения';
$string['script'] = 'Скрипт';
$string['show'] = 'Показать';
$string['show_checker_msg'] = 'Показывать сообщение чекера студентам';
$string['size'] = 'Размер';
$string['slots'] = 'Свободно / всего слотов';
$string['solution'] = 'Исходный код решения';
$string['solutionfile'] = 'Или загрузите файл с решением';
$string['solutionlist'] = 'Список решений';
$string['sortby'] = 'Сортировка';
$string['started'] = 'Начало проверки';
$string['status'] = 'Статус';
$string['student'] = 'Студент';
$string['submit'] = 'Отправить';
$string['submitted'] = 'Время отправки';
$string['successsubmit'] = 'Решение успешно отправлено.';
$string['syncfrombridge'] = 'Синхронизировать из bridge';
$string['syncsuccess'] = 'Задача успешно синхронизирована из bridge.';
$string['tags'] = 'Теги';
$string['tagsdetails'] = 'Изменить теги';
$string['teacherartifacts'] = 'Артефакты для преподавателя';
$string['testingid'] = 'ID тестирования';
$string['testingrun'] = 'Запуск тестирования';
$string['testno'] = 'Тест №{$a}';
$string['testresults'] = 'Результаты по тестам';
$string['thiscontester'] = 'Этот контестер';
$string['time'] = 'Время исполнения';
$string['timelimit'] = 'Ограничение времени';
$string['timelimit_ms'] = 'Ограничение времени (мс)';
$string['to'] = 'по';
$string['total'] = 'Всего';
$string['totalpoints'] = 'Всего баллов';
$string['totalsolved'] = 'Решено';
$string['truncated'] = 'обрезано';
$string['updatesuccess'] = 'Изменения внесены успешно.';
$string['upload_format'] = 'Формат пакета';
$string['upload_format_direct_bundle'] = 'Direct bundle (.zip + JSON спецификация)';
$string['upload_format_polygon_zip'] = 'Пакет Polygon (.zip)';
$string['upload_spec_invalid_json'] = 'Спецификация должна быть корректным JSON.';
$string['upload_spec_json'] = 'Спецификация direct_bundle (JSON)';
$string['upload_spec_required'] = 'Для формата direct_bundle требуется JSON спецификация.';
$string['uploadanothertask'] = 'Загрузить ещё одну задачу';
$string['uploadsuccess'] = 'Задача успешно загружена и синхронизирована.';
$string['uploadsuccessnosync'] = 'Задача загружена, но bridge не вернул URL задачи для синхронизации.';
$string['uploadtask'] = 'Загрузить новую задачу';
$string['viewable'] = 'все решения доступны для просмотра';
$string['viewown'] = 'участники могут просматривать собственные решения';
$string['viewsource'] = 'Посмотреть код';

// Bridge diagnostics.
$string['bridgecapabilities'] = 'Возможности инвокеров';
$string['bridgeping'] = 'Состояние bridge';
$string['bridgeschemacaps'] = 'Поддержка схемы БД';
$string['bridgestorage'] = 'Хранилище артефактов';
$string['bridgeunreachablefallback'] = 'Bridge временно недоступен ({$a}). Показаны все активные языки из БД.';

// Errors & warnings.
$string['accessdenied'] = 'Доступ запрещён.';
$string['fileerror'] = 'Ошибка при загрузке файла, проверьте указанный файл.';
$string['incorrect_cm_id'] = 'Неверный id модуля';
$string['incorrect_contester_id'] = 'Неверный id контеста';
$string['invalidartifact'] = 'Запрошен недопустимый артефакт.';
$string['invaliddate'] = 'Указана некорректная дата; использован диапазон по умолчанию.';
$string['invalidformat'] = 'Недопустимый формат пакета.';
$string['invalidsubmitid'] = 'Неверный ID решения.';
$string['misconfigured_course'] = 'Не найден курс, соответствующий контесту';
$string['missingproblemurl'] = 'Укажите URL задачи.';
$string['missingslug'] = 'Укажите slug задачи.';
$string['missingspec'] = 'Для direct_bundle необходимо указать JSON спецификацию.';
$string['noproblem'] = 'Нет такой задачи.';
$string['notesting'] = 'Для этого решения ещё нет запуска тестирования.';
$string['shudchuzcode'] = 'Необходимо вставить текст решения или загрузить файл!';
$string['shudchuzlang'] = 'Необходимо выбрать язык!';
$string['shudchuzprob'] = 'Необходимо выбрать задачу!';

// Events & tasks.
$string['event_solution_viewed'] = 'Просмотр исходного кода решения';
$string['event_submission_created'] = 'Отправлено решение';
$string['task_sync_grades'] = 'Синхронизация оценок контестера в журнал оценок';

// Settings.
$string['settings_bridge_heading'] = 'Подключение к bridge-moodle';
$string['settings_bridge_url'] = 'URL bridge';
$string['settings_bridge_url_desc'] = 'Базовый URL или Unix-сокет bridge-moodle (например, unix:///run/bridge-moodle/school.sock или http://127.0.0.1:8080).';
$string['settings_bridge_token'] = 'Bearer-токен bridge';
$string['settings_bridge_token_desc'] = 'Необязательный Bearer-токен для заголовка Authorization при запросах к bridge-moodle.';
$string['settings_bridge_timeout'] = 'Таймаут bridge (сек)';
$string['settings_bridge_timeout_desc'] = 'Таймаут HTTP-запросов к API bridge-moodle.';
$string['settings_grade_ping_token'] = 'Bearer-токен grade_ping.php';
$string['settings_grade_ping_token_desc'] = 'Общий Bearer-токен, проверяемый в grade_ping.php. Должен совпадать с [moodle].grade_ping_token в bridge-moodle.toml.';
$string['settings_frontend_id'] = 'Frontend ID';
$string['settings_frontend_id_desc'] = 'Необязательный идентификатор фронтенда для проверки в grade_ping.php.';
$string['settings_legacy_sanitize_code'] = 'Устаревшая фильтрация исходного кода';
$string['settings_legacy_sanitize_code_desc'] = 'При включении комментирует Console.Read в файловом режиме и system("pause"); перед отправкой.';

// Verdict status strings.
$string['status.0'] = 'В очереди...';
$string['status.1'] = 'Компиляция успешна';
$string['status.2'] = 'Ошибка при компиляции';
$string['status.10'] = 'Тест принят';
$string['status.11'] = 'Превышен лимит времени';
$string['status.12'] = 'Ошибка при выполнении';
$string['status.13'] = 'Неверный ответ';
$string['status.14'] = 'Ошибка представления';
$string['status.15'] = 'Превышен лимит памяти';
$string['status.16'] = 'Неверный выходной файл или ошибка при тестировании';
$string['status.17'] = 'Частичное решение';
$string['status.21'] = 'Отклонено';

// Months (legacy compatibility).
$string['january'] = 'Январь';
$string['february'] = 'Февраль';
$string['march'] = 'Март';
$string['april'] = 'Апрель';
$string['may'] = 'Май';
$string['june'] = 'Июнь';
$string['july'] = 'Июль';
$string['august'] = 'Август';
$string['september'] = 'Сентябрь';
$string['october'] = 'Октябрь';
$string['november'] = 'Ноябрь';
$string['december'] = 'Декабрь';

// Privacy API metadata.
$string['privacy:metadata:contester_submits'] = 'Хранит метаданные решений, отправленных пользователями.';
$string['privacy:metadata:contester_submits:contester'] = 'Идентификатор экземпляра контестера.';
$string['privacy:metadata:contester_submits:student'] = 'Идентификатор пользователя, отправившего решение.';
$string['privacy:metadata:contester_submits:problem'] = 'Внешний идентификатор задачи (dbid).';
$string['privacy:metadata:contester_submits:lang'] = 'Идентификатор языка программирования.';
$string['privacy:metadata:contester_submits:iomethod'] = 'Выбранный режим ввода/вывода (0 файловый, 1 консольный).';
$string['privacy:metadata:contester_submits:submitted_uts'] = 'Время отправки решения.';
$string['privacy:metadata:contester_submits:processed'] = 'Код состояния обработки.';
$string['privacy:metadata:contester_submits:source_size'] = 'Размер исходного кода в байтах.';
$string['privacy:metadata:contester_submits:source_digest'] = 'Контрольная сумма исходного кода.';
$string['privacy:metadata:contester_testings'] = 'Хранит запуски тестирования решений пользователей.';
$string['privacy:metadata:contester_testings:submitid'] = 'Идентификатор связанного решения.';
$string['privacy:metadata:contester_testings:start_uts'] = 'Время начала тестирования.';
$string['privacy:metadata:contester_testings:finish_uts'] = 'Время окончания тестирования.';
$string['privacy:metadata:contester_testings:compiled'] = 'Успешность компиляции.';
$string['privacy:metadata:contester_testings:taken'] = 'Количество выполненных тестов.';
$string['privacy:metadata:contester_testings:passed'] = 'Количество пройденных тестов.';
$string['privacy:metadata:contester_results'] = 'Хранит результаты отдельных тестов для решений пользователей.';
$string['privacy:metadata:contester_results:testingid'] = 'Идентификатор связанного запуска тестирования.';
$string['privacy:metadata:contester_results:test'] = 'Номер теста.';
$string['privacy:metadata:contester_results:result'] = 'Числовой код вердикта по тесту.';
$string['privacy:metadata:contester_results:timex'] = 'Время выполнения в миллисекундах.';
$string['privacy:metadata:contester_results:memory'] = 'Использование памяти в байтах.';
$string['privacy:metadata:contester_results:testerexitcode'] = 'Код возврата чекера.';
$string['privacy:metadata:bridge_moodle'] = 'Исходный код решения и идентификатор пользователя передаются в bridge-moodle для компиляции, тестирования и хранения артефактов.';
$string['privacy:metadata:bridge_moodle:user_id'] = 'Идентификатор пользователя Moodle, связанный с решением.';
$string['privacy:metadata:bridge_moodle:source'] = 'Исходный код отправленного решения.';
