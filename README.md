# Raven EdW

Sentry defaults for Drupal sites that use [Raven](https://www.drupal.org/project/raven)
and are deployed in release directories, e.g.
`/var/www/artifacts/<site>/release-0357/web`.

Supports Drupal 10, 11 and 12.

## The problem

Sentry groups events by their stack frames. Without this module:

- Every frame contains the release directory
  (`/var/www/artifacts/<site>/release-NNNN/...`), so each deployment turns
  every existing error into a new issue.
- Frames from compiled Twig templates contain hashes that change whenever the
  Twig cache is rebuilt, which also splits issues.
- No release is sent, so Sentry cannot tell in which deployment an error
  appeared or was fixed, and "Resolved in next release" does not work.

## What it does

The module alters the Sentry client options when Raven creates the client
(web requests, Drush, and the fatal error handler):

| Option | Value |
|---|---|
| `prefixes` | The project root, so frames read `/web/core/...` in every release. |
| `in_app_exclude` | The compiled Twig directory (`<public files>/php/twig/`), so its hashed frames do not affect grouping. |
| `release` | The release directory name (e.g. `release-0357`), only when it matches `release-NNNN` and no release is set by `SENTRY_RELEASE` or the Raven configuration. |

## Recommended Raven settings

When the module is installed (not during a configuration import), it applies
these Raven settings once. They remain editable in
`/admin/config/development/logging` and are exported with the site's
configuration.

| Setting | Value | Why |
|---|---|---|
| Log levels | emergency to warning | Warnings include PHP warnings, which are usually real bugs. Notices and below are noise. |
| Ignored channels | `page not found`, `access denied` | 404 and 403 come from crawlers and scanners, not from the application. |
| Ignored messages | `The submitted value ... is not allowed.` | Scanners submitting values that form validation already rejects. |
| Rate limit | 20 events per request | A request logging more is a flood; the first events are enough to debug it. |
| Stack traces | on | Needed to locate errors. |
| Fatal error and Drush handlers | on | Fatal errors and Drush/cron errors are reported too. |
| Reflection tracing, user data, request body | off | Keeps personal data and secrets out of Sentry (GDPR). |

Existing ignored channels and messages are kept; the recommended ones are
added.

## Server configuration

Keep environment-specific values out of the exported configuration and set
them on each server instead. Raven reads these environment variables:

| Variable | Example | Note |
|---|---|---|
| `SENTRY_DSN` | `https://<key>@sentry.example.com/<id>` | Never commit the DSN in `raven.settings.yml`. |
| `SENTRY_ENVIRONMENT` | `production`, `staging` | Otherwise every server reports the environment from the exported configuration. |
| `SENTRY_RELEASE` | `release-0357` | Optional. Overrides the release detected from the directory name. |

Alternatively, set them in the server's `settings.local.php`, e.g.
`$config['raven.settings']['client_key'] = '...';`.

## Installation

Add this repository to your project's `composer.json` and require it:

```json
"repositories": [
    {"type": "vcs", "url": "https://github.com/eaudeweb/raven_edw.git"}
]
```

```
composer require eaudeweb/raven_edw
drush en raven_edw
drush cex
```

Commit the exported `core.extension.yml` and `raven.settings.yml`. Other
environments get the same settings from the configuration import.

## Limitations

- The Twig exclusion assumes the default PHP storage location under the public
  files directory.
- Issues created before the module was enabled are not merged; resolve or merge
  them in Sentry once.
