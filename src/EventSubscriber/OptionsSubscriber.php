<?php

namespace Drupal\raven_edw\EventSubscriber;

use Drupal\Core\StreamWrapper\PublicStream;
use Drupal\raven\Event\OptionsAlter;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Makes Sentry issues stable across deployments.
 *
 * Each deployment lives in its own directory (.../release-NNNN/web) and
 * rebuilds the compiled Twig templates under new hashed names. Both end up in
 * the stack frames Sentry groups by, so every deployment created new issues.
 */
class OptionsSubscriber implements EventSubscriberInterface {

  public function __construct(protected string $appRoot) {
  }

  /**
   * Sets the release and the paths used for grouping.
   */
  public function onOptionsAlter(OptionsAlter $event): void {
    $project_root = dirname($this->appRoot);
    $release = basename($project_root);
    if (empty($event->options['release']) && preg_match('/^release-\d+$/', $release)) {
      $event->options['release'] = $release;
    }
    // Report paths relative to the project root, e.g. /web/core/...
    $event->options['prefixes'][] = $project_root . '/';
    // Keep compiled Twig templates out of the in-app frames used for grouping.
    $public_path = realpath(PublicStream::basePath());
    if ($public_path) {
      $event->options['in_app_exclude'][] = $public_path . '/php/twig/';
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [OptionsAlter::class => 'onOptionsAlter'];
  }

}
