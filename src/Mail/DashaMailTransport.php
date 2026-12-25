<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Mail;

use DashaMail\Laravel\Contracts\Client;
use DashaMail\Laravel\Exceptions\ApiException;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\MessageConverter;
use Throwable;

final class DashaMailTransport extends AbstractTransport
{
    public function __construct(private readonly \Closure $resolve)
    {
        parent::__construct();
    }

    public function __toString(): string
    {
        return 'dashamail+api://api.dashamail.com';
    }

    public function client(): Client
    {
        return ($this->resolve)();
    }

    protected function doSend(SentMessage $message): void
    {
        try {
            $original = $message->getOriginalMessage();
            if (! $original instanceof Message) {
                throw new TransportException('DashaMail requires a structured MIME message.');
            }
            $email = MessageConverter::toEmail($original);
            $body = (new PayloadFactory)->make($email, $message->getEnvelope());
            $result = $this->client()->send($body);
            $message->setMessageId($result->transactionId());
        } catch (ApiException $error) {
            throw new TransportException($error->getMessage(), $error->apiCode, $error);
        } catch (Throwable $error) {
            throw new TransportException('DashaMail transport failed ('.get_debug_type($error).').', 0, $error);
        }
    }
}
