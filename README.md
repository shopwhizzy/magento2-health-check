# ShopWhizzy Health Check for Magento 2

A free, read-only health check for Magento 2.4 stores. One admin page and one CLI command tell you:

- whether your Magento version is **missing security patches** for its release line, and when Adobe's support for that line ends
- whether your **PHP version** still gets security fixes
- **deploy mode** (production, default or developer)
- an **admin URL** that bots guess first (`/admin`, `/backend` ...)
- **two-factor login** for the admin turned off
- **admin security settings**: secret keys in URLs, account sharing, CAPTCHA, session length
- **admin accounts** with names bots guess, or unused for 180 days
- **HTTPS** for the admin and every store view
- **files left in public folders**: database dumps, archives, `phpinfo.php`, Adminer, `pub/.git`
- **cron** stopped or failing
- **cache** types turned off
- **indexers** waiting for a reindex
- **search, cache and session storage**: OpenSearch or Elasticsearch not answering, cache and sessions in files
- **developer settings** left on: template hints, debug logging, unsigned static files
- **disk space** running out
- **PHP OPcache** off or too small

Every finding comes with what to do about it.

Once a day it also runs on its own and puts a message in the admin's notification inbox when a new critical problem or warning shows up, so nobody has to remember to look.

### How it differs from other health check modules

Modules like `fruitcake/magento2-health-check` and `integer-net/magento2-health-check` give uptime monitors an endpoint that answers "is the store up?" (database, cache, search, queues). This one is an audit for the people who run the store: it looks for **security risks and neglect** (missing patches, end of support, weak admin settings, exposed files, stopped cron) and tells you what to do. They work well side by side.

Works with Magento Open Source, Adobe Commerce and Mage-OS on the 2.4 line, PHP 8.1 to 8.5.

## Install

```bash
composer require shopwhizzy/magento2-health-check
bin/magento module:enable ShopWhizzy_HealthCheck
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f
bin/magento cache:flush
```

Without Composer: copy the files to `app/code/ShopWhizzy/HealthCheck` and run the same commands from `module:enable` on.

## Use

**Admin:** System > Tools > **Store Health Check**. The ACL resource is `ShopWhizzy_HealthCheck::report`.

**CLI:**

```bash
bin/magento shopwhizzy:health-check          # table
bin/magento shopwhizzy:health-check --json   # for scripts
```

The command exits with `2` when something critical is found, `1` for warnings and `0` otherwise, so you can run it from CI or a daily cron and get alerted.

## Privacy

The checks only read configuration, a few database tables (`admin_user`, `cron_schedule`, indexer state) and file names in the web roots. They change nothing.

To know the newest release of each Magento line, the module downloads the small public list `releases.json` from this repository at most twice a day. Nothing about your store is sent with that request. Turn it off in Stores > Configuration > Advanced > ShopWhizzy Health Check; the list bundled with the module is used instead.

## Add your own check

Implement `ShopWhizzy\HealthCheck\Model\Check\CheckInterface` and add it to the `checks` argument of `ShopWhizzy\HealthCheck\Model\Runner` in your module's `di.xml`.

## Need a hand?

The module is made by [ShopWhizzy](https://shopwhizzy.com), Magento developers since 2008 and a Hyvä partner. We apply [security patches and upgrades](https://shopwhizzy.com/magento-upgrade-service) at fixed prices, with a staging test first and 90 days of support after delivery, and we host Magento stores on servers that stay patched. Get the [free Magento security alerts](https://shopwhizzy.com/magento-security-alerts) by email.

## License

MIT
