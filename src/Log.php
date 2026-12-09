<?php /** @noinspection PhpPluralMixedCanBeReplacedWithArrayInspection */

namespace Bayfront\MultiLogger;

use Bayfront\MultiLogger\Exceptions\ChannelNotFoundException;
use Closure;
use Monolog\Logger;

class Log
{

    /**
     * Logger instances, keyed by channel name.
     *
     * @var array<string, Logger>
     */
    private array $channels = [];

    private string $default_channel;
    private string $current_channel;

    /**
     * Log constructor.
     *
     * @param Logger $logger (Automatically set as the default and current channel)
     */
    public function __construct(Logger $logger)
    {
        $this->addChannel($logger);
        $this->default_channel = $logger->getName();
        $this->current_channel = $logger->getName();
    }

    /*
     * ############################################################
     * Channels
     * ############################################################
     */

    /**
     * Return array of channel names.
     *
     * @return string[]
     */
    public function getChannels(): array
    {
        // Numeric string keys are cast to integers by PHP
        return array_map('strval', array_keys($this->channels));
    }

    /**
     * Return name of default channel.
     *
     * @return string
     */
    public function getDefaultChannel(): string
    {
        return $this->default_channel;
    }

    /**
     * Set name of current channel.
     *
     * @param string $channel
     *
     * @return void
     */
    private function setCurrentChannel(string $channel): void
    {
        $this->current_channel = $channel;
    }

    /**
     * Return name of current channel.
     *
     * @return string
     */
    public function getCurrentChannel(): string
    {
        return $this->current_channel;
    }

    /**
     * Add a logger instance as a new channel with the same name.
     *
     * If an existing instance exists with the same name, it will be overwritten.
     *
     * @param Logger $logger
     *
     * @return self
     */
    public function addChannel(Logger $logger): self
    {
        $this->channels[$logger->getName()] = $logger;
        return $this;
    }

    /**
     * Does channel name exist?
     *
     * @param string $channel
     *
     * @return bool
     */
    public function isChannel(string $channel): bool
    {
        return isset($this->channels[$channel]);
    }

    /**
     * Returns Logger instance for a given channel.
     *
     * @param string $channel (Name of channel to return. If empty string, the current channel will be returned.)
     *
     * @return Logger
     *
     * @throws ChannelNotFoundException
     */
    public function getChannel(string $channel = ''): Logger
    {

        if ($channel === '') {
            $channel = $this->getCurrentChannel();
        }

        if (!isset($this->channels[$channel])) {
            throw new ChannelNotFoundException('Unable to get channel (' . $channel . '): channel not found');
        }

        return $this->channels[$channel];

    }

    /**
     * Set the current channel name to be used for the next logged event.
     *
     * By default, all logged events will be logged to the default channel used in the constructor.
     *
     * @param string $channel
     *
     * @return self
     *
     * @throws ChannelNotFoundException
     */
    public function channel(string $channel): self
    {

        if (!$this->isChannel($channel)) {
            throw new ChannelNotFoundException('Unable to use channel (' . $channel . '): channel not found');
        }

        $this->setCurrentChannel($channel);

        return $this;

    }

    /*
     * ############################################################
     * Logging events
     * ############################################################
     */

    /**
     * Log to the current channel, then reset the current channel to the default channel,
     * even if the logger throws an exception.
     *
     * @param Closure(Logger): void $callback
     *
     * @return void
     */
    private function write(Closure $callback): void
    {

        $logger = $this->channels[$this->getCurrentChannel()] ?? null;

        if ($logger === null) {
            return;
        }

        try {
            $callback($logger);
        } finally {
            $this->setCurrentChannel($this->getDefaultChannel());
        }

    }

    /**
     * System is unusable.
     *
     * @param string $message
     * @param array<mixed> $context
     *
     * @return void
     */
    public function emergency(string $message, array $context = []): void
    {
        $this->write(fn(Logger $logger) => $logger->emergency($message, $context));
    }

    /**
     * Action must be taken immediately.
     *
     * Example: Entire website down, database unavailable, etc. This should
     * trigger the SMS alerts and wake you up.
     *
     * @param string $message
     * @param array<mixed> $context
     *
     * @return void
     */
    public function alert(string $message, array $context = []): void
    {
        $this->write(fn(Logger $logger) => $logger->alert($message, $context));
    }

    /**
     * Critical conditions.
     *
     * Example: Application component unavailable, unexpected exception.
     *
     * @param string $message
     * @param array<mixed> $context
     *
     * @return void
     */
    public function critical(string $message, array $context = []): void
    {
        $this->write(fn(Logger $logger) => $logger->critical($message, $context));
    }

    /**
     * Runtime errors that do not require immediate action but should typically
     * be logged and monitored.
     *
     * @param string $message
     * @param array<mixed> $context
     *
     * @return void
     */
    public function error(string $message, array $context = []): void
    {
        $this->write(fn(Logger $logger) => $logger->error($message, $context));
    }

    /**
     * Exceptional occurrences that are not errors.
     *
     * Example: Use of deprecated APIs, poor use of an API, undesirable things
     * that are not necessarily wrong.
     *
     * @param string $message
     * @param array<mixed> $context
     *
     * @return void
     */
    public function warning(string $message, array $context = []): void
    {
        $this->write(fn(Logger $logger) => $logger->warning($message, $context));
    }

    /**
     * Normal but significant events.
     *
     * @param string $message
     * @param array<mixed> $context
     *
     * @return void
     */
    public function notice(string $message, array $context = []): void
    {
        $this->write(fn(Logger $logger) => $logger->notice($message, $context));
    }

    /**
     * Interesting events.
     *
     * Example: User logs in, SQL logs.
     *
     * @param string $message
     * @param array<mixed> $context
     *
     * @return void
     */
    public function info(string $message, array $context = []): void
    {
        $this->write(fn(Logger $logger) => $logger->info($message, $context));
    }

    /**
     * Detailed debug information.
     *
     * @param string $message
     * @param array<mixed> $context
     *
     * @return void
     */
    public function debug(string $message, array $context = []): void
    {
        $this->write(fn(Logger $logger) => $logger->debug($message, $context));
    }

    /**
     * Logs with an arbitrary level.
     *
     * The level is validated by Monolog, which throws an exception if it is invalid.
     *
     * @param mixed $level (A Monolog, PSR-3 or RFC 5424 level)
     * @param string $message
     * @param array<mixed> $context
     *
     * @return void
     */
    public function log(mixed $level, string $message, array $context = []): void
    {
        // @phpstan-ignore argument.type (Level is passed through to Monolog unchanged, which validates it)
        $this->write(fn(Logger $logger) => $logger->log($level, $message, $context));
    }

}
