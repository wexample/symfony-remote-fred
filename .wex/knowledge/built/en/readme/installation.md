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
