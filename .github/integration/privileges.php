<?php declare(strict_types=1);

/**
 * Every privilege of a signal or a form has its description in permissionLabels (the acl.neon of its package).
 *
 * php privileges.php <app>
 *   Prints the privileges without one and exits with 1. A signal without a privilege attribute of drago-ex/permission
 *   gets the name of the signal as its privilege, so a forgotten #[View] on a signal that only reads shows up here
 *   as a privilege nobody described. A page without a description shows the title of its template, so pages are
 *   left out.
 */

use App\Presentation\Backend\Permission\PrivilegeList;
use Drago\Permission\PrivilegeCatalog;
use Nette\Security\Authorizator;
use Nette\Security\Permission;

$app = $argv[1] ?? null;
if (!is_string($app) || !is_dir($app)) {
	fwrite(STDERR, "Usage: php privileges.php <app>\n");
	exit(2);
}

require $app . '/vendor/autoload.php';

$container = (new App\Bootstrap)->bootConsoleApplication();
$list = $container->getByType(PrivilegeList::class);
$acl = $container->getByType(Authorizator::class);
assert($acl instanceof Permission);

$missing = [];
$count = 0;
foreach ($acl->getResources() as $resource) {
	$labels = $list->getLabels($resource);
	foreach ($list->getSources($resource) as $privilege => $kinds) {
		if (array_keys($kinds) === [PrivilegeCatalog::Page]) {
			continue;
		}

		$count++;
		if (!isset($labels[$privilege])) {
			$places = array_merge(...array_values($kinds));
			$missing[] = "$resource: $privilege (" . implode(', ', $places) . ')';
		}
	}
}

if ($missing !== []) {
	echo "Privileges without a description in permissionLabels (a missing privilege attribute or label):\n";
	echo implode("\n", $missing), "\n";
	exit(1);
}

echo "$count privileges of signals and forms, all described\n";
