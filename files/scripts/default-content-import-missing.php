<?php

/**
 * @file
 * Imports a module's default content that a site doesn't have yet:
 *
 *   drush php:script default-content-import-missing.php yudl_default_content
 *
 * default_content imports a module's content/ folder only when the module is
 * installed, and its importer fails on a UUID that already exists. This script
 * skips those, so it is safe to re-run and never overwrites edits made on the
 * site. Use it to add content shipped after the module was installed, such as
 * the About menu links on production.
 *
 * Nodes are imported before menu links, so a link's target_uuid resolves.
 */

use Drupal\Component\Serialization\Yaml;

$module = $extra[0] ?? NULL;
if (!$module || !\Drupal::moduleHandler()->moduleExists($module)) {
  print "Usage: drush php:script default-content-import-missing.php <enabled module>\n";
  return;
}

$dir = DRUPAL_ROOT . '/' . \Drupal::service('extension.list.module')->getPath($module) . '/content';
$order = ['node', 'menu_link_content'];
$types = array_map('basename', glob("$dir/*", GLOB_ONLYDIR));
usort($types, fn($a, $b) => (array_search($a, $order) === FALSE ? 99 : array_search($a, $order)) <=> (array_search($b, $order) === FALSE ? 99 : array_search($b, $order)));

$normalizer = \Drupal::service('default_content.content_entity_normalizer');
$repository = \Drupal::service('entity.repository');
$created = 0;
$skipped = 0;
foreach ($types as $type) {
  foreach (glob("$dir/$type/*.yml") as $file) {
    $data = Yaml::decode(file_get_contents($file));
    if ($repository->loadEntityByUuid($data['_meta']['entity_type'], $data['_meta']['uuid'])) {
      $skipped++;
      continue;
    }
    $entity = $normalizer->denormalize($data);
    $entity->enforceIsNew(TRUE);
    $entity->save();
    $created++;
    print "Created $type " . $entity->id() . ': ' . $entity->label() . "\n";
  }
}
print "$created created, $skipped already on the site.\n";
