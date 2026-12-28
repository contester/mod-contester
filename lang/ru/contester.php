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
$string['addoruploadtask'] = 'Добавить / загрузить задачу';
$string['addtocontest'] = 'Добавить в этот контест после синхронизации';
$string['backend_ref'] = 'URL задачи в backend';
$string['backend_ref_help'] = 'Поддерживаемые форматы: URL дескриптора Polygon https://polygon.codeforces.com/<token>/<owner>/<name> (режим legacy/гибридный), ссылка из браузера Polygon с ?problemId=<id>, polygon://main/id/<id>, polygon://main/p/<owner>/<name> или polygon://main/<contest_id>/<letter> (при настроенных api_key/api_secret в director, включая гибридный режим), либо direct://<frontend>/<slug>. Необязательный суффикс @<revision> фиксирует ревизию.';
$string['backend_revision'] = 'Ревизия';
$string['backend_revision_help'] = 'Номер ревизии пакета задачи. Укажите 0, чтобы загрузить последнюю READY-ревизию из Polygon или bridge.';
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
$string['dbid_help'] = 'Числовой внешний идентификатор задачи, сохраняемый в посылках. Оставьте 0 для новой задачи (будет назначен следующий свободный dbid) или укажите существующий dbid для обновления задачи.';
$string['dbid_hint'] = '0 = назначить новый dbid';
$string['defintoupload'] = 'Пакет задачи (.zip)';
$string['defintoupload_help'] = 'Загрузите Standard- или Full-пакет Polygon (.zip с файлом problem.xml внутри) либо архив direct_bundle с JSON-спецификацией.';
$string['deletedcontest'] = '[удалённый контест]';
$string['deletedproblem'] = '[удалённая задача]';
$string['deltags'] = 'Удалить теги';
$string['description'] = 'Условие';
$string['details'] = 'Подробности';
$string['digest'] = 'SHA-256 дайджест';
$string['download'] = 'Скачать';
$string['downloadarchive'] = 'Скачать ZIP-архив';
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
$string['importandsync'] = 'Импортировать / синхронизировать';
$string['linkandsync'] = 'Импортировать или синхронизировать задачу из Polygon / bridge';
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
$string['problem_slug_help'] = 'Короткий идентификатор в нижнем регистре по шаблону ^[a-z0-9][a-z0-9_-]{0,63}$ (например, a-plus-b).';
$string['problem_url_hint'] = 'URL дескриптора https://polygon.codeforces.com/<token>/<owner>/<name>, ссылка Polygon с ?problemId=<id>, polygon://main/id/<id>, polygon://main/p/<owner>/<name>, polygon://main/<contest_id>/<letter> или direct://<frontend>/<slug>. Форматы через API требуют api_key/api_secret в director (режим API или гибридный).';
$string['revision_hint'] = '0 = последняя ревизия';
$string['revision_hint_current'] = '0 = последняя; сейчас: #{$a}';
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
$string['sort_name'] = 'По алфавиту (ФИО)';
$string['sort_solved'] = 'По количеству решённых задач';
$string['sort_points'] = 'По сумме баллов';
$string['sortable_column'] = 'Сортируемый столбец';
$string['sorted_status'] = 'Отсортировано: {$a->column}, {$a->direction}, строк: {$a->count}';
$string['order'] = 'Порядок';
$string['reorder_handle_label'] = 'Изменить порядок задачи {$a}';
$string['reorder_move_up'] = 'Переместить задачу {$a} выше';
$string['reorder_move_down'] = 'Переместить задачу {$a} ниже';
$string['reorder_hint'] = 'Перетащите маркер (⋮⋮) или используйте кнопки ↑ / ↓ (либо Пробел и стрелки на маркере), чтобы изменить порядок.';
$string['reorder_saving'] = 'Сохранение порядка…';
$string['reorder_saved'] = 'Порядок сохранён.';
$string['reorder_failed'] = 'Не удалось автоматически сохранить порядок ({$a}). Нажмите «Сохранить изменения».';
$string['reorder_moved_status'] = 'Задача «{$a->name}» перемещена на позицию {$a->pos} из {$a->total}.';
$string['reorder_grabbed_status'] = 'Захвачена задача «{$a->name}» (позиция {$a->pos} из {$a->total}). Стрелки Вверх/Вниз — переместить, Пробел или Enter — отпустить, Escape — отменить.';
$string['reorder_dropped_status'] = 'Задача «{$a->name}» оставлена на позиции {$a->pos} из {$a->total}.';
$string['reorder_cancelled_status'] = 'Перемещение задачи «{$a->name}» отменено.';
$string['orderupdated'] = 'Порядок задач обновлён.';
$string['problemnavigation'] = 'Навигация по задачам контеста';
$string['prevproblem'] = 'Предыдущая';
$string['nextproblem'] = 'Следующая';
$string['usedincontests'] = 'Контесты, в которых используется задача';
$string['usedincontests_summary'] = 'Используется в контестах: {$a}';
$string['usedincontests_summary_hidden'] = 'Используется в контестах: {$a->visible} (и ещё {$a->hidden})';
$string['usedin_none'] = 'Задача сейчас не добавлена ни в один активный контест.';
$string['usedin_more_hidden'] = 'и ещё в {$a} других контестах.';
$string['submissionscount'] = 'Посылки';
$string['contests'] = 'Контесты';
$string['hiddenlabel'] = 'скрыт';
$string['openproblem'] = 'Открыть задачу';
$string['myproblemsolutions'] = 'Мои решения этой задачи';
$string['myproblemsolutions_summary'] = 'Мои решения этой задачи: верных {$a->accepted}, всего {$a->total}';
$string['acceptedonly'] = 'Только верные';
$string['allsubmissions'] = 'Все';
$string['fullproblemhistory'] = 'Полная история по задаче →';
$string['showingfirstn'] = 'Показаны последние {$a} посылок.';
$string['userhistory'] = 'История посылок';
$string['myhistory'] = 'Моя история посылок';
$string['allhistory'] = 'Все (история)';
$string['historylink'] = 'История';
$string['historylink_title'] = 'История посылок: {$a}';
$string['searchusers'] = 'Найти пользователя';
$string['searchusers_placeholder'] = 'ФИО, логин или email';
$string['nousersfound'] = 'Подходящие пользователи не найдены.';
$string['searchresults'] = 'Найдено';
$string['viewprofile'] = 'Профиль Moodle';
$string['archivedlabel'] = 'архивный';
$string['verdict_pending'] = 'В очереди / тестируется';
$string['resetfilters'] = 'Сбросить';
$string['totalsubmissions'] = 'Всего посылок';
$string['acceptedsubmissions'] = 'Принято (AC)';
$string['uniquesolved'] = 'Решено задач (уникальных)';
$string['toplanguages'] = 'Популярные языки';
$string['langstats'] = 'Статистика по языкам';
$string['stats_period_all'] = 'За всё время';
$string['stats_period_year'] = 'Последние 12 месяцев';
$string['stats_period_by_year'] = 'По годам';
$string['stats_sitewide'] = 'Весь сайт';
$string['stats_reset_sitewide'] = 'Сбросить (весь сайт)';
$string['stats_this_contest_only'] = 'Только этот контест';
$string['stats_share_pct'] = 'Доля %';
$string['stats_ac_pct'] = '% AC';
$string['stats_unique_users'] = 'Уникальных пользователей';
$string['stats_languages_count'] = 'Языков';
$string['stats_yearly_chart_title'] = 'Посылки по языкам и календарным годам';
$string['stats_year'] = 'Год';
$string['stats_yearly_matrix'] = 'Сводка по годам';
$string['stats_yearly_details'] = 'Подробная разбивка по годам';
$string['stats_year_summary'] = '{$a->total} посылок, {$a->accepted} AC ({$a->ac_pct}%), {$a->users} уникальных пользователей';
$string['started'] = 'Начало проверки';
$string['status'] = 'Статус';
$string['student'] = 'Студент';
$string['submit'] = 'Отправить';
$string['submitted'] = 'Время отправки';
$string['successsubmit'] = 'Решение успешно отправлено.';
$string['syncfrombridge'] = 'Синхронизировать из bridge';
$string['synclatest'] = 'Обновить до последней ревизии';
$string['syncsuccess'] = 'Задача успешно синхронизирована из bridge.';
$string['syncsuccessadded'] = 'Задача успешно синхронизирована из bridge и добавлена в этот контест.';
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
$string['upload_format_help'] = 'Выберите «Пакет Polygon (.zip)» для архивов из Polygon или «Direct bundle» для собственных пакетов с JSON-спецификацией.';
$string['upload_format_direct_bundle'] = 'Direct bundle (.zip + JSON спецификация)';
$string['upload_format_polygon_zip'] = 'Пакет Polygon (.zip)';
$string['upload_spec_invalid_json'] = 'Спецификация должна быть корректным JSON.';
$string['upload_spec_json'] = 'Спецификация direct_bundle (JSON)';
$string['upload_spec_required'] = 'Для формата direct_bundle требуется JSON спецификация.';
$string['upload_succeeded_sync_failed'] = 'Архив загружен в director под адресом {$a}, но синхронизация условия не удалась. Повторите синхронизацию этого URL в верхней форме без повторной загрузки ZIP.';
$string['uploadanothertask'] = 'Загрузить ещё одну задачу';
$string['uploadsuccess'] = 'Задача успешно загружена и синхронизирована.';
$string['uploadsuccessadded'] = 'Задача успешно загружена, синхронизирована и добавлена в этот контест.';
$string['uploadsuccessnosync'] = 'Задача загружена, но bridge не вернул URL задачи для синхронизации.';
$string['uploadtask'] = 'Загрузить пакет задачи (.zip)';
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
$string['err_dbid_positive'] = 'dbid должен быть положительным целым числом.';
$string['err_dbid_duplicate'] = 'dbid {$a} уже занят другой задачей.';
$string['err_dbid_non_negative'] = 'dbid должен быть равен 0 или положительному целому числу.';
$string['err_non_negative'] = 'Значение не может быть отрицательным.';
$string['err_ref_empty'] = 'Укажите URL задачи.';
$string['err_ref_too_long'] = 'URL задачи превышает ограничение 255 символов.';
$string['err_ref_whitespace'] = 'URL задачи не должен содержать пробелы.';
$string['err_ref_invalid_revision_suffix'] = 'Некорректный суффикс @revision. Укажите положительное целое число (например, @3) или уберите суффикс для последней ревизии.';
$string['err_ref_polygon_editor_url'] = 'Похоже, вставлена ссылка на браузерный редактор Polygon без корректного числового problemId (?contestId=, ?ccid=, /edit-*, /problems или /contests). Скопируйте ссылку с ?problemId=<id> либо используйте polygon://main/id/<id>, polygon://main/p/<owner>/<name> или полный URL дескриптора.';
$string['err_ref_polygon_contest_page_url'] = 'Это ссылка на страницу контеста Polygon (/c/<id>), а не на отдельную задачу. Используйте polygon://main/<contest_id>/<letter> или URL дескриптора задачи.';
$string['err_ref_trailing_problem_xml'] = 'Уберите /problem.xml из конца URL задачи.';
$string['err_ref_polygon_short_path'] = 'В URL Polygon не хватает сегментов пути. Используйте https://polygon.codeforces.com/<token>/<owner>/<name>, ссылку с ?problemId=<id>, polygon://main/id/<id> или polygon://main/p/<owner>/<name>.';
$string['err_ref_invalid_polygon_uri'] = 'Некорректный URI polygon://. Используйте polygon://<instance>/p/<owner>/<name> или polygon://<instance>/<contest_id>/<letter>.';
$string['err_ref_invalid_direct_uri'] = 'Некорректный URI direct://. Используйте direct://<frontend>/<slug> (строчные латинские буквы, цифры, _ и -).';
$string['err_ref_unsupported_scheme'] = 'Неподдерживаемая схема URL. Ссылка должна начинаться с https://, http://, polygon:// или direct://.';
$string['err_ref_invalid_url'] = 'Некорректный формат URL задачи.';
$string['err_ref_invalid_slug'] = 'Некорректный slug. Начинайте со строчной латинской буквы или цифры; допустимы a-z, 0-9, _ и - (до 64 символов).';
$string['err_sync_timeout'] = 'Превышено время ожидания ответа от bridge/Polygon. Подождите немного и повторите попытку или загрузите экспортированный ZIP-пакет Polygon.';
$string['err_sync_unreachable'] = 'Не удалось подключиться к bridge-moodle. Проверьте, что сервис работает, или обратитесь к администратору.';
$string['err_sync_upload_too_large'] = 'Загружаемый архив превышает максимально допустимый размер. Уменьшите пакет или обратитесь к администратору.';
$string['err_sync_rate_limited'] = 'Polygon ограничил частоту запросов (HTTP 429). Подождите 30–60 секунд и повторите попытку.';
$string['err_sync_unknown_instance'] = 'Экземпляр Polygon из URL не настроен в director. Проверьте имя экземпляра (обычно main) или обратитесь к администратору.';
$string['err_sync_package_not_ready'] = 'В Polygon ещё нет собранного пакета со статусом READY. Соберите Standard- или Full-пакет в Polygon, дождитесь статуса READY и повторите попытку.';
$string['err_sync_invalid_zip'] = 'Загруженный файл не является корректным ZIP-архивом задачи или не содержит problem.xml. Экспортируйте Standard- или Full-пакет из Polygon.';
$string['err_sync_invalid_slug'] = 'Slug задачи отклонён сервером. Используйте строчные латинские буквы, цифры, _ и - (начало с буквы или цифры, до 64 символов).';
$string['err_sync_api_required'] = 'Импорт по problemId или /p/<owner>/<name> требует настроенных ключей Polygon API (api_key и api_secret) в director.toml (гибридный режим или режим API). Либо используйте полный URL дескриптора или загрузите экспортированный ZIP-пакет Polygon.';
$string['err_sync_polygon_access_or_cloudflare'] = 'Polygon отклонил доступ, вернул HTML/страницу Cloudflare вместо XML/ZIP или не принял API-ключи. Проверьте права доступа/дескриптор в Polygon или загрузите ZIP-пакет вручную.';
$string['err_sync_not_found_or_unshared'] = 'Задача не найдена или не расшарена для настроенной учётной записи/дескриптора Polygon. Проверьте URL и права доступа в Polygon.';
$string['err_sync_invalid_url'] = 'Сервер отклонил формат URL задачи. Сверьте ссылку с поддерживаемыми форматами в справке ниже.';
$string['err_sync_generic'] = 'Синхронизация задачи не удалась. Проверьте техническую деталь ниже и повторите попытку.';
$string['warn_sync_statement_missing'] = 'Backend не вернул текст условия задачи (метаданные и примеры могли обновиться).';
$string['warn_sync_statement_pdf_fallback'] = 'Условие получено в формате PDF и прикреплено как файл {$a}. Для отображения текста с MathJax включите HTML-условие в Polygon и пересоберите пакет.';
$string['warn_sync_statement_binary_fallback'] = 'Условие содержало бинарные данные и прикреплено как файл {$a}.';
$string['warn_sync_bridge_warning'] = 'Предупреждение bridge: {$a}';
$string['polygon_guide_summary'] = 'Справка: как добавить задачу из Polygon';
$string['polygon_guide_html'] = '<h5 class="h6">1. Прямой импорт / синхронизация из Polygon (рекомендуется)</h5>'
    . '<p>Используйте верхнюю форму. Выберите формат ссылки под настройку director:</p>'
    . '<ul>'
    . '<li><strong>URL дескриптора</strong> (режим legacy или гибридный): <code>https://polygon.codeforces.com/&lt;token&gt;/&lt;owner&gt;/&lt;name&gt;</code></li>'
    . '<li><strong>Ссылка из браузера Polygon с <code>problemId</code></strong> (нужны <code>api_key</code>/<code>api_secret</code> в <code>director.toml</code>, режим API или гибридный): например, <code>https://polygon.codeforces.com/p?problemId=12345</code> или <code>/edit-start?problemId=12345&amp;ccid=...</code></li>'
    . '<li><strong>URI задачи по ID через API</strong> (режим API или гибридный): <code>polygon://main/id/&lt;problem_id&gt;</code> (например, <code>polygon://main/id/12345</code>)</li>'
    . '<li><strong>URI задачи через API</strong> (режим API или гибридный): <code>polygon://main/p/&lt;owner&gt;/&lt;name&gt;</code></li>'
    . '<li><strong>URI задачи контеста через API</strong> (режим API или гибридный): <code>polygon://main/&lt;contest_id&gt;/&lt;letter&gt;</code> (например, <code>polygon://main/5001/A</code>)</li>'
    . '</ul>'
    . '<p>В <strong>гибридном режиме</strong> (<code>use_api = false</code> при заданных <code>api_key</code>/<code>api_secret</code> в <code>director.toml</code>) старые контесты и URL дескрипторов продолжают работать без изменений, а <code>?problemId=</code>, <code>polygon://main/id/&lt;id&gt;</code> и <code>/p/&lt;owner&gt;/&lt;name&gt;</code> работают через Polygon API.</p>'
    . '<p><strong>Не вставляйте</strong> ссылки из браузера Polygon <em>без</em> корректного числового <code>problemId</code> (<code>/problems</code>, <code>/contests</code>, <code>/edit-start</code> без <code>problemId</code>, <code>?contestId=</code>, <code>?ccid=</code>), ссылки на контест <code>/c/&lt;id&gt;</code> или URL с <code>/problem.xml</code> на конце.</p>'
    . '<h5 class="h6 mt-3">2. Что проверить в Polygon перед синхронизацией</h5>'
    . '<ul>'
    . '<li>Соберите <strong>Standard</strong> или <strong>Full</strong> пакет в Polygon и дождитесь статуса <strong>READY</strong>.</li>'
    . '<li>Включите <strong>HTML</strong>-условия для русского/английского языка (PDF прикрепляется как файл для скачивания).</li>'
    . '<li>Убедитесь, что ссылка-дескриптор действительна или задача расшарена аккаунту портала в Polygon.</li>'
    . '</ul>'
    . '<h5 class="h6 mt-3">3. Обновление до новой ревизии</h5>'
    . '<p>Оставьте поле <strong>Ревизия</strong> равным <code>0</code>, чтобы получить последнюю READY-ревизию. На странице предпросмотра также доступна кнопка <strong>Обновить до последней ревизии</strong>. Для фиксации конкретной ревизии укажите её номер (или добавьте <code>@&lt;rev&gt;</code> в конец URL).</p>'
    . '<h5 class="h6 mt-3">4. Загрузка ZIP-пакета (резервный способ)</h5>'
    . '<p>Если Polygon недоступен или заблокирован, скачайте Standard/Full ZIP-пакет (с <code>problem.xml</code> внутри) и загрузите его во второй форме с форматом <code>polygon_zip</code> и slug в нижнем регистре (<code>a-z</code>, <code>0-9</code>, <code>_</code>, <code>-</code>).</p>'
    . '<h5 class="h6 mt-3">5. Добавление задачи в контест</h5>'
    . '<p>Оставьте включённым флажок <strong>Добавить в этот контест после синхронизации</strong> или подключите задачу позже на вкладке <strong>Задачи</strong>.</p>'
    . '<h5 class="h6 mt-3">6. Частые ошибки</h5>'
    . '<table class="table table-sm table-bordered mb-0"><thead><tr><th>Ошибка</th><th>Решение</th></tr></thead><tbody>'
    . '<tr><td>Отклонена ссылка редактора</td><td>Используйте ссылку с <code>?problemId=&lt;id&gt;</code>, <code>polygon://main/id/&lt;id&gt;</code>, URL дескриптора или <code>polygon://main/p/&lt;owner&gt;/&lt;name&gt;</code>.</td></tr>'
    . '<tr><td>HTTP 409 / требуются ключи Polygon API</td><td>Настройте <code>api_key</code>/<code>api_secret</code> в <code>director.toml</code> (гибридный режим или API), используйте полный URL дескриптора или загрузите ZIP-архив.</td></tr>'
    . '<tr><td>Нет пакета READY</td><td>Соберите пакет в Polygon и дождитесь завершения сборки.</td></tr>'
    . '<tr><td>HTTP 403 / Cloudflare / ошибка XML</td><td>Проверьте права в Polygon или загрузите ZIP-архив вручную.</td></tr>'
    . '<tr><td>Задача не найдена / не расшарена</td><td>Проверьте owner/name и права доступа в Polygon.</td></tr>'
    . '<tr><td>HTTP 429</td><td>Подождите 30–60 секунд и повторите попытку.</td></tr>'
    . '</tbody></table>';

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
