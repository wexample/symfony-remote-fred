# symfony-remote-fred

Version: 2.0.0

FRED, the St. Louis Fed's economic data, as a symfony-remote: the days a release — the inflation, the employment — came out and will come out

## Table of Contents

- [Installation](#installation)
- [Introduction](#introduction)

## Installation

```php
// config/bundles.php
Wexample\SymfonyRemote\WexampleSymfonyRemoteBundle::class => ['all' => true],
Wexample\SymfonyRemoteFred\WexampleSymfonyRemoteFredBundle::class => ['all' => true],
```

It takes a key, free, asked on `https://fredaccount.stlouisfed.org/apikeys` and set in `FRED_API_KEY`. Without it, FRED reads *Unconfigured* and is not asked.

```yaml
# config/packages/wexample_symfony_remote_fred.yaml — every value optional
wexample_symfony_remote_fred:
  api_key: '%env(default::FRED_API_KEY)%'
  user_agent: 'my-app/1.0'
  options: { timeout: 60, retries: 3, retry_delay: 5 }    # php-api ClientOptions, in seconds
```

`symfony-remote-fred` reads FRED, the economic series gathered by the Federal Reserve Bank of Saint Louis: American inflation, jobs, rates, some eight hundred thousand of them.

It reads them as they were told. A figure of the economy is corrected for months after it comes out; FRED keeps what each series said on each past day, and `FredClient` gives the first figure told, with the day it was — then the days the next ones are due.

`FredClient` is a `symfony-remote`: `remote:status` says whether it answers.
