<?php

namespace Bayfront\MultiLogger\Tests;

use Bayfront\MultiLogger\ChannelName;
use Bayfront\MultiLogger\Exceptions\ChannelNotFoundException;
use Bayfront\MultiLogger\Exceptions\MultiLoggerException;
use Bayfront\MultiLogger\Log;
use InvalidArgumentException;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use RuntimeException;

class LogTestThrowingHandler extends AbstractProcessingHandler
{

    protected function write(LogRecord $record): void
    {
        throw new RuntimeException('Handler failure');
    }

}

class LogTest extends TestCase
{

    private TestHandler $app_handler;

    private TestHandler $audit_handler;

    private Log $log;

    protected function setUp(): void
    {

        $this->app_handler = new TestHandler();
        $this->audit_handler = new TestHandler();

        $app = new Logger(ChannelName::APP);
        $app->pushHandler($this->app_handler);

        $audit = new Logger(ChannelName::AUDIT);
        $audit->pushHandler($this->audit_handler);

        $this->log = new Log($app);
        $this->log->addChannel($audit);

    }

    /*
     * ############################################################
     * Channels
     * ############################################################
     */

    public function testConstructorSetsDefaultAndCurrentChannel(): void
    {
        $this->assertSame(ChannelName::APP, $this->log->getDefaultChannel());
        $this->assertSame(ChannelName::APP, $this->log->getCurrentChannel());
    }

    public function testGetChannels(): void
    {
        $this->assertSame([ChannelName::APP, ChannelName::AUDIT], $this->log->getChannels());
    }

    public function testGetChannelsReturnsNumericNamesAsStrings(): void
    {
        $this->log->addChannel(new Logger('100'));
        $this->assertSame([ChannelName::APP, ChannelName::AUDIT, '100'], $this->log->getChannels());
    }

    public function testAddChannelReturnsSelf(): void
    {
        $this->assertSame($this->log, $this->log->addChannel(new Logger(ChannelName::CLI)));
    }

    public function testAddChannelOverwritesExistingChannel(): void
    {

        $replacement = new Logger(ChannelName::AUDIT);

        $this->log->addChannel($replacement);

        $this->assertSame($replacement, $this->log->getChannel(ChannelName::AUDIT));
        $this->assertCount(2, $this->log->getChannels());

    }

    public function testIsChannel(): void
    {
        $this->assertTrue($this->log->isChannel(ChannelName::APP));
        $this->assertTrue($this->log->isChannel(ChannelName::AUDIT));
        $this->assertFalse($this->log->isChannel(ChannelName::CLI));
        $this->assertFalse($this->log->isChannel(''));
    }

    public function testIsChannelUsesExactNames(): void
    {

        $this->log->addChannel(new Logger('100'));

        $this->assertTrue($this->log->isChannel('100'));
        $this->assertFalse($this->log->isChannel('1e2'));
        $this->assertFalse($this->log->isChannel(' 100'));
        $this->assertFalse($this->log->isChannel('100.0'));

    }

    public function testGetChannel(): void
    {
        $this->assertSame(ChannelName::AUDIT, $this->log->getChannel(ChannelName::AUDIT)->getName());
    }

    public function testGetChannelReturnsCurrentChannelWhenEmpty(): void
    {

        $this->assertSame(ChannelName::APP, $this->log->getChannel()->getName());
        $this->assertSame(ChannelName::APP, $this->log->getChannel('')->getName());

        $this->log->channel(ChannelName::AUDIT);

        $this->assertSame(ChannelName::AUDIT, $this->log->getChannel()->getName());

    }

    public function testGetChannelThrowsWhenNotFound(): void
    {
        $this->expectException(ChannelNotFoundException::class);
        $this->expectExceptionMessage('Unable to get channel (' . ChannelName::CLI . '): channel not found');
        $this->log->getChannel(ChannelName::CLI);
    }

    public function testGetChannelThrowsForLooselyEqualName(): void
    {
        $this->log->addChannel(new Logger('100'));
        $this->expectException(ChannelNotFoundException::class);
        $this->log->getChannel('1e2');
    }

    public function testChannelSetsCurrentChannel(): void
    {
        $this->assertSame($this->log, $this->log->channel(ChannelName::AUDIT));
        $this->assertSame(ChannelName::AUDIT, $this->log->getCurrentChannel());
        $this->assertSame(ChannelName::APP, $this->log->getDefaultChannel());
    }

    public function testChannelThrowsWhenNotFound(): void
    {

        try {
            $this->log->channel(ChannelName::CLI);
            $this->fail('Expected ChannelNotFoundException');
        } catch (ChannelNotFoundException $e) {
            $this->assertSame('Unable to use channel (' . ChannelName::CLI . '): channel not found', $e->getMessage());
        }

        $this->assertSame(ChannelName::APP, $this->log->getCurrentChannel());

    }

    public function testChannelThrowsForLooselyEqualName(): void
    {
        $this->log->addChannel(new Logger('100'));
        $this->expectException(ChannelNotFoundException::class);
        $this->log->channel(' 100');
    }

    public function testExceptionsExtendMultiLoggerException(): void
    {
        $this->expectException(MultiLoggerException::class);
        $this->log->getChannel(ChannelName::CLI);
    }

    /*
     * ############################################################
     * Logging events
     * ############################################################
     */

    /**
     * @return array<string, array{string, Level}>
     */
    public static function levelProvider(): array
    {
        return [
            'emergency' => ['emergency', Level::Emergency],
            'alert' => ['alert', Level::Alert],
            'critical' => ['critical', Level::Critical],
            'error' => ['error', Level::Error],
            'warning' => ['warning', Level::Warning],
            'notice' => ['notice', Level::Notice],
            'info' => ['info', Level::Info],
            'debug' => ['debug', Level::Debug]
        ];
    }

    /**
     * @dataProvider levelProvider
     */
    public function testLogsToDefaultChannel(string $method, Level $level): void
    {

        $this->callLevel($method, 'Default message', ['key' => 'value']);

        $this->assertTrue($this->app_handler->hasRecordThatContains('Default message', $level));
        $this->assertSame(['key' => 'value'], $this->app_handler->getRecords()[0]->context);
        $this->assertFalse($this->audit_handler->hasRecords($level));

    }

    /**
     * @dataProvider levelProvider
     */
    public function testLogsToCurrentChannelThenResets(string $method, Level $level): void
    {

        $this->log->channel(ChannelName::AUDIT);
        $this->callLevel($method, 'Audit message');

        $this->assertTrue($this->audit_handler->hasRecordThatContains('Audit message', $level));
        $this->assertFalse($this->app_handler->hasRecords($level));
        $this->assertSame(ChannelName::APP, $this->log->getCurrentChannel());

        $this->callLevel($method, 'Next message');

        $this->assertTrue($this->app_handler->hasRecordThatContains('Next message', $level));

    }

    public function testChainedChannelLogging(): void
    {

        $this->log->channel(ChannelName::AUDIT)->info('Chained message');

        $this->assertTrue($this->audit_handler->hasInfoThatContains('Chained message'));
        $this->assertSame(ChannelName::APP, $this->log->getCurrentChannel());

    }

    public function testLogWithArbitraryLevel(): void
    {

        $this->log->log(LogLevel::WARNING, 'PSR-3 level');
        $this->log->log(Level::Error, 'Monolog level');
        $this->log->channel(ChannelName::AUDIT)->log(Level::Info->value, 'Integer level');

        $this->assertTrue($this->app_handler->hasWarningThatContains('PSR-3 level'));
        $this->assertTrue($this->app_handler->hasErrorThatContains('Monolog level'));
        $this->assertTrue($this->audit_handler->hasInfoThatContains('Integer level'));
        $this->assertSame(ChannelName::APP, $this->log->getCurrentChannel());

    }

    public function testLogWithInvalidLevelThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->log->log('invalid', 'Message');
    }

    public function testChannelResetsWhenHandlerThrows(): void
    {

        $failing = new Logger(ChannelName::ERROR);
        $failing->pushHandler(new LogTestThrowingHandler());

        $this->log->addChannel($failing);

        try {
            $this->log->channel(ChannelName::ERROR)->error('Message');
            $this->fail('Expected RuntimeException');
        } catch (RuntimeException $e) {
            $this->assertSame('Handler failure', $e->getMessage());
        }

        $this->assertSame(ChannelName::APP, $this->log->getCurrentChannel());

        $this->log->info('After failure');

        $this->assertTrue($this->app_handler->hasInfoThatContains('After failure'));

    }

    public function testChannelResetsWhenLevelIsInvalid(): void
    {

        try {
            $this->log->channel(ChannelName::AUDIT)->log('invalid', 'Message');
            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException) {
            // Expected
        }

        $this->assertSame(ChannelName::APP, $this->log->getCurrentChannel());

    }

    public function testGetChannelDoesNotResetCurrentChannel(): void
    {

        $this->log->channel(ChannelName::AUDIT)->getChannel()->info('Direct message');

        $this->assertTrue($this->audit_handler->hasInfoThatContains('Direct message'));
        $this->assertSame(ChannelName::AUDIT, $this->log->getCurrentChannel());

    }

    /**
     * @param string $method
     * @param string $message
     * @param array<mixed> $context
     *
     * @return void
     */
    private function callLevel(string $method, string $message, array $context = []): void
    {

        match ($method) {
            'emergency' => $this->log->emergency($message, $context),
            'alert' => $this->log->alert($message, $context),
            'critical' => $this->log->critical($message, $context),
            'error' => $this->log->error($message, $context),
            'warning' => $this->log->warning($message, $context),
            'notice' => $this->log->notice($message, $context),
            'info' => $this->log->info($message, $context),
            'debug' => $this->log->debug($message, $context),
            default => throw new RuntimeException('Unknown method: ' . $method)
        };

    }

}
