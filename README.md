## Multi-Logger

An easy-to-use library used to manage multiple [Monolog](https://github.com/Seldaek/monolog) channels from a single class.

- [License](#license)
- [Author](#author)
- [Requirements](#requirements)
- [Installation](#installation)
- [Tests](#tests)
- [Usage](#usage)

## License

This project is open source and available under the [MIT License](LICENSE).

## Author

<img src="https://cdn1.onbayfront.com/bfm/brand/bfm-logo.svg" alt="Bayfront Media" width="250" />

- [Bayfront Media homepage](https://www.bayfrontmedia.com?utm_source=github&amp;utm_medium=direct)
- [Bayfront Media GitHub](https://github.com/bayfrontmedia)

## Requirements

- PHP `^8.1` (Tested up to `8.5`)

## Installation

```shell
composer require bayfrontmedia/multi-logger
```

## Tests

```shell
composer install
composer test
composer analyse
```

## Usage

**NOTE:** All exceptions thrown by Multi-Logger extend `Bayfront\MultiLogger\Exceptions\MultiLoggerException`, so you can choose to catch exceptions as narrowly or broadly as you like. 

Multi-Logger exists in order to manage multiple Monolog channels from a single class.

In some cases, you may still need to interact with the `Monolog\Logger` object directly, and Multi-Logger allows you to do that via the [getChannel](#getchannel) method.

A `Logger` instance must be passed to the constructor, and will automatically be set as the default and current channel.

To aid in consistency when referencing log channels, the `Bayfront\MultiLogger\ChannelName` class contains constants with suggested channel names, including:

- `ACTIVITY`
- `API`
- `APP`
- `AUDIT`
- `CLI`
- `DATABASE`
- `CONTROLLER`
- `DEV`
- `ERROR`
- `HEALTH`
- `HTTP`
- `JOB`
- `MODEL`
- `NOTIFICATION`
- `OPS`
- `PRIVILEGES`
- `PROD`
- `QA`
- `QUEUE`
- `REQUEST`
- `RESPONSE`
- `ROUTER`
- `SCHEDULE`
- `SECURITY`
- `STAGING`
- `STORAGE`
- `SYSTEM`

**Example:**

```php
use Bayfront\MultiLogger\ChannelName;
use Bayfront\MultiLogger\Log;
use Monolog\Logger;
use Monolog\Handler\FirePHPHandler;

$app_channel = new Logger(ChannelName::APP);
$app_channel->pushHandler(new FirePHPHandler());

$log = new Log($app_channel);
```

After each logged event, the current channel is reset to the default channel, even if a handler throws an exception.
Using the `Logger` instance returned by [getChannel](#getchannel) to log events directly does not reset the current channel.

### Public methods

- [getChannels](#getchannels)
- [getDefaultChannel](#getdefaultchannel)
- [getCurrentChannel](#getcurrentchannel)
- [addChannel](#addchannel)
- [isChannel](#ischannel)
- [getChannel](#getchannel)
- [channel](#channel)

**Logging events**

- [emergency](#emergency)
- [alert](#alert)
- [critical](#critical)
- [error](#error)
- [warning](#warning)
- [notice](#notice)
- [info](#info)
- [debug](#debug)
- [log](#log)

<hr />

### getChannels

**Description:**

Return array of channel names.

**Parameters:**

- (None)

**Returns:**

- (array)

<hr />

### getDefaultChannel

**Description:**

Return name of default channel.

**Parameters:**

- (None)

**Returns:**

- (string)

<hr />

### getCurrentChannel

**Description:**

Return name of current channel.

**Parameters:**

- (None)

**Returns:**

- (string)

<hr />

### addChannel

**Description:**

Add a logger instance as a new channel with the same name.

If an existing instance exists with the same name, it will be overwritten.

**Parameters:**

- `$logger` (object): `Monolog\Logger` object

**Returns:**

- (self)

**Example:**

```php
use Bayfront\MultiLogger\ChannelName;
use Monolog\Logger;
use Monolog\Handler\FirePHPHandler;

$audit_channel = new Logger(ChannelName::AUDIT);
$audit_channel->pushHandler(new FirePHPHandler());

$log->addChannel($audit_channel);
```

<hr />

### isChannel

**Description:**

Does channel name exist?

**Parameters:**

- `$channel` (string)

**Returns:**

- (bool)

**Example:**

```php
if ($log->isChannel(ChannelName::APP)) {
    // Do something
}
```

<hr />

### getChannel

**Description:**

Returns `Logger` instance for a given channel.

**Parameters:**

- `$channel = ''` (string): Name of channel to return. If empty string, the current channel will be returned.

**Returns:**

- (object): `Monolog\Logger` object

**Throws:**

- `Bayfront\MultiLogger\Exceptions\ChannelNotFoundException`

**Example:**

```php
try {

    $app_channel = $log->getChannel(ChannelName::APP);

} catch (ChannelNotFoundException $e) {
    // Handle the exception, such as by logging it to the default channel
    $log->error($e->getMessage());
}
```

<hr />

### channel

**Description:**

Set the current channel name to be used for the next logged event.

By default, all logged events will be logged to the default channel used in the constructor.

**Parameters:**

- `$channel` (string)

**Returns:**

- (self)

**Throws:**

- `Bayfront\MultiLogger\Exceptions\ChannelNotFoundException`

**Example:**

```php
try {
    
    $log->channel(ChannelName::AUDIT)->info('This is an informational log message.');
    
} catch (ChannelNotFoundException $e) {
    // Handle the exception, such as by logging it to the default channel
    $log->error($e->getMessage());
}
```

<hr />

### emergency

**Description:**

System is unusable.

**Parameters:**

- `$message` (string)
- `$context` (array)

**Returns:**

- (void)

<hr />

### alert

**Description:**

Action must be taken immediately.

Example: Entire website down, database unavailable, etc.
This should trigger the SMS alerts and wake you up.

**Parameters:**

- `$message` (string)
- `$context` (array)

**Returns:**

- (void)

<hr />

### critical

**Description:**

Critical conditions.

Example: Application component unavailable, unexpected exception.

**Parameters:**

- `$message` (string)
- `$context` (array)

**Returns:**

- (void)

<hr />

### error

**Description:**

Runtime errors that do not require immediate action but should typically be logged and monitored.

**Parameters:**

- `$message` (string)
- `$context` (array)

**Returns:**

- (void)

<hr />

### warning

**Description:**

Exceptional occurrences that are not errors.

Example: Use of deprecated APIs, poor use of an API, undesirable things that are not necessarily wrong.

**Parameters:**

- `$message` (string)
- `$context` (array)

**Returns:**

- (void)

<hr />

### notice

**Description:**

Normal but significant events.

**Parameters:**

- `$message` (string)
- `$context` (array)

**Returns:**

- (void)

<hr />

### info

**Description:**

Interesting events.

Example: User logs in, SQL logs.

**Parameters:**

- `$message` (string)
- `$context` (array)

**Returns:**

- (void)

<hr />

### debug

**Description:**

Detailed debug information.

**Parameters:**

- `$message` (string)
- `$context` (array)

**Returns:**

- (void)

<hr />

### log

**Description:**

Logs with an arbitrary level.

**Parameters:**

- `$level` (mixed): A Monolog, PSR-3 or RFC 5424 level
- `$message` (string)
- `$context` (array)

**Returns:**

- (void)

**Throws:**

- `InvalidArgumentException` (thrown by Monolog if the level is invalid)