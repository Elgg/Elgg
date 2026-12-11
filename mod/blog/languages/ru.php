<?php
/**
 * Translation file
 *
 * Note: don't change the return array to short notation because Transifex can't handle those during `tx push -s`
 */

return array(
	'item:object:blog' => 'Блог',
	'collection:object:blog' => 'Блоги',
	'list:object:blog:no_results' => 'Блоги не найдены',
	
	'collection:object:blog:all' => 'Все блоги',
	'collection:object:blog:owner' => 'Блоги %s',
	'collection:object:blog:group' => 'Блоги группы',
	'collection:object:blog:friends' => 'Блоги друзей',
	'add:object:blog' => 'Создать публикацию',
	'edit:object:blog' => 'Изменить публикацию',
	
	'notification:object:blog:publish' => "Отправить уведомление при публикации блога",
	'notifications:mute:object:blog' => "о блоге '%s'",
	'menu:blog_archive:header' => "Архив блога",
	
	'entity:edit:object:blog:success' => 'Блог сохранен',

	'blog:revisions' => 'Редакции',
	'blog:revisions:current' => 'Текущая версия',
	'blog:archives' => 'Архив',

	'groups:tool:blog' => 'Включить блог группы',
	'groups:tool:blog:description' => 'Разрешить членам группы вести блоги в этой группе.',

	// Editing
	'blog:excerpt' => 'Краткое описание',
	'blog:body' => 'Сообщение',
	'blog:save_status' => 'Сохранено: ',

	'blog:revision' => 'Редакция',
	
	// messages
	'blog:message:saved' => 'Публикация сохранена.',
	'blog:error:cannot_save' => 'Не удается сохранить публикацию.',
	'blog:error:cannot_write_to_container' => 'Недостаточно прав для сохранения блога в группе.',
	'blog:edit_revision_notice' => '(Старая версия)',
	'blog:error:missing:title' => 'Введите название!',
	'blog:error:missing:description' => 'Заполните сообщение публикации!',
	'blog:error:post_not_found' => 'Не удается найти указанную запись в блоге.',
	'blog:error:revision_not_found' => 'Не удается найти эту версию.',

	// river
	'river:object:blog:create' => '%s опубликовал в блоге %s',
	'river:object:blog:comment' => '%s прокомментировал в блоге %s',

	// notifications
	'blog:notify:summary' => 'Новая запись блога %s',
	'blog:notify:subject' => 'Новая запись блога: %s',
	'blog:notify:body' => '%s опубликовал новый пост: %s

%s

Просмотр и комментирование  поста:
%s',
	
	'notification:mentions:object:blog:subject' => '%s упомянул вас в записи блога',

	// widget
	'widgets:blog:name' => 'Записи блога',
	'widgets:blog:description' => 'Показать последние посты',
	'blog:moreblogs' => 'Показать больше постов',
	'blog:numbertodisplay' => 'Число отображаемых постов',
);
