<?php declare(strict_types=1);

/**
 * Imports the demo data of a Netis project: articles with categories and comments (some waiting for approval),
 * static pages, images of the gallery, roles with their privileges and a few user accounts.
 *
 * Run it in the root of the project, after bin/project-setup (it needs the tables and the connection of
 * local/db.neon):
 *
 *     php <path>/demo/import.php
 *
 * It can be run again: what already exists (an article or a page with the same slug, a user with the same e-mail,
 * a role, an image) is left as it is. A part whose package is not installed (its table is missing) is skipped.
 * Never run it on a production database: the accounts have a known password.
 */

const DbConfig = 'local/db.neon';

$root = getcwd();
if ($root === false || !is_file($root . '/vendor/autoload.php') || !is_file($root . '/' . DbConfig)) {
	fwrite(STDERR, "ERROR: Run the script in the root of the project (vendor/autoload.php and " . DbConfig . " were not found).\n");
	exit(1);
}

require $root . '/vendor/autoload.php';

$data = require __DIR__ . '/data.php';
$dbConfig = Nette\Neon\Neon::decodeFile($root . '/' . DbConfig)['dibi'] ?? null;
if (!is_array($dbConfig)) {
	fwrite(STDERR, 'ERROR: ' . DbConfig . " has no dibi section with the database connection.\n");
	exit(1);
}

$db = new Dibi\Connection($dbConfig);
$tables = $db->query('SHOW TABLES')->fetchPairs();
$has = static fn(string $table): bool => in_array($table, $tables, true);
$ago = static fn(int $days, int $hour = 9): DateTimeImmutable => (new DateTimeImmutable("-$days days"))->setTime($hour, 15);
$done = static function (string $what, int $count): void {
	echo str_pad($what, 22) . ($count > 0 ? "$count added" : 'nothing new') . "\n";
};
$copy = static function (string $from, string $to, ?DateTimeImmutable $time = null): bool {
	if (is_file($to)) {
		return false;
	}

	Nette\Utils\FileSystem::copy($from, $to);
	if ($time !== null) {
		touch($to, $time->getTimestamp());
	}

	return true;
};


// --- roles with their privileges (drago-ex/project-permission)
if ($has('roles') && $has('role_privileges')) {
	$count = 0;
	foreach ($data['roles'] as $name => $role) {
		if ($db->query('SELECT COUNT(*) FROM [roles] WHERE [name] = %s', $name)->fetchSingle() > 0) {
			continue;
		}

		$db->query('INSERT INTO [roles] %v', ['name' => $name, 'title' => $role['title'], 'description' => $role['description'], 'icon' => $role['icon']]);
		foreach ($role['privileges'] as $resource => $privileges) {
			foreach ($privileges as $privilege) {
				$db->query('INSERT IGNORE INTO [role_privileges] %v', ['role' => $name, 'resource' => $resource, 'privilege' => $privilege]);
			}
		}

		$count++;
	}

	$done('Roles', $count);
}


// --- user accounts (drago-ex/project-auth); the first administrator is the author of the articles
$authorId = null;
if ($has('users') && $has('user_roles')) {
	$passwords = new Nette\Security\Passwords;
	$count = 0;
	foreach ($data['users'] as $user) {
		if ($db->query('SELECT COUNT(*) FROM [users] WHERE [email] = %s', $user['email'])->fetchSingle() > 0) {
			continue;
		}

		$db->query('INSERT INTO [users] %v', [
			'username' => $user['username'],
			'email' => $user['email'],
			'password' => $passwords->hash($data['password']),
			'token' => Nette\Utils\Random::generate(32),
			'verified_at' => new DateTimeImmutable,
		]);
		if ($user['role'] !== null) {
			$db->query('INSERT IGNORE INTO [user_roles] %v', ['user_id' => $db->getInsertId(), 'role' => $user['role']]);
		}

		$count++;
	}

	$done('Users', $count);
	$authorId = $db->query('SELECT MIN([user_id]) FROM [user_roles] WHERE [role] = %s', 'admin')->fetchSingle();
}


// --- images of the gallery (drago-ex/project-gallery): files only, the newest first by their time
if (is_dir($root . '/app/Model/Gallery')) {
	$count = 0;
	Nette\Utils\FileSystem::createDir($root . '/www/upload/gallery');
	foreach (array_values(glob(__DIR__ . '/images/gallery/*.jpg') ?: []) as $i => $file) {
		$count += (int) $copy($file, $root . '/www/upload/gallery/' . basename($file), $ago($i + 1));
	}

	$done('Gallery images', $count);
}


// --- blog (drago-ex/project-blog): categories, articles, comments
if ($has('blog_article') && $has('blog_category') && $has('blog_comment')) {
	$count = 0;
	$categories = [];
	foreach ($data['categories'] as $slug => $name) {
		$id = $db->query('SELECT [id] FROM [blog_category] WHERE [slug] = %s', $slug)->fetchSingle();
		if ($id === null) {
			$db->query('INSERT INTO [blog_category] %v', ['slug' => $slug, 'name' => $name]);
			$id = $db->getInsertId();
			$count++;
		}

		$categories[$slug] = $id;
	}

	$done('Blog categories', $count);

	$articles = $comments = 0;
	Nette\Utils\FileSystem::createDir($root . '/www/upload/blog');
	foreach ($data['articles'] as $article) {
		if ($db->query('SELECT COUNT(*) FROM [blog_article] WHERE [slug] = %s', $article['slug'])->fetchSingle() > 0) {
			continue;
		}

		if ($article['image'] !== null) {
			$copy(__DIR__ . '/images/blog/' . $article['image'], $root . '/www/upload/blog/' . $article['image']);
		}

		$published = $article['days'] !== null ? $ago($article['days']) : null;
		$db->query('INSERT INTO [blog_article] %v', [
			'category_id' => $article['category'] !== null ? $categories[$article['category']] : null,
			'slug' => $article['slug'],
			'title' => $article['title'],
			'perex' => $article['perex'],
			'image' => $article['image'],
			'content' => $article['content'],
			'status' => $article['status'],
			'comments_enabled' => 1,
			'author_id' => $authorId,
			'published_at' => $published,
			'created_at' => $published ?? new DateTimeImmutable,
			'updated_at' => $published ?? new DateTimeImmutable,
		]);
		$articleId = $db->getInsertId();
		$articles++;

		foreach ($article['comments'] as $i => $comment) {
			$db->query('INSERT INTO [blog_comment] %v', [
				'article_id' => $articleId,
				'author_name' => $comment['name'],
				'author_email' => $comment['email'],
				'content' => $comment['text'],
				'approved' => (int) $comment['approved'],
				// in the order they were written, even on the same day
				'created_at' => $ago($comment['days'], 10)->modify("+$i hours"),
			]);
			$comments++;
		}
	}

	$done('Blog articles', $articles);
	$done('Blog comments', $comments);
}


// --- static pages (drago-ex/project-static-page)
if ($has('static_page')) {
	$count = 0;
	foreach ($data['pages'] as $page) {
		if ($db->query('SELECT COUNT(*) FROM [static_page] WHERE [slug] = %s', $page['slug'])->fetchSingle() > 0) {
			continue;
		}

		$db->query('INSERT INTO [static_page] %v', [
			'slug' => $page['slug'],
			'title' => $page['title'],
			'description' => $page['description'],
			'content' => $page['content'],
			'status' => $page['status'],
			'in_menu' => (int) ($page['menu'] !== null),
			'menu_position' => $page['menu'] ?? 0,
		]);
		$count++;
	}

	$done('Static pages', $count);
}


// caches of the project (the slugs of the pages for the router, the menu of the website) know nothing about the import
Nette\Utils\FileSystem::delete($root . '/temp/cache');

echo "\nDemo accounts (password {$data['password']}): " . implode(', ', array_column($data['users'], 'email')) . "\n";
